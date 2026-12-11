<?php

declare(strict_types=1);

namespace App\Application\UseCase\Membership\ChangeMembership;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\MembershipPresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Membership\InvalidMembershipChangeException;
use App\Domain\Exception\Membership\MembershipNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\Port\Repository\MembershipRepositoryInterface;
use App\Domain\ValueObject\Decision\DecisionKind;
use App\Domain\ValueObject\Decision\DecisionRecordId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Membership\MembershipCategory;
use App\Domain\ValueObject\Membership\MembershipId;
use App\Domain\ValueObject\Membership\MembershipStatus;

/**
 * An administrator of the structure changes the category of a membership (only them may make a
 * member an "expert volunteer"), suspends it, reinstates it or ends it. Nobody changes their own
 * membership; each change is kept in the history, with the value it replaces.
 *
 * @implements UseCaseInterface<ChangeMembershipRequest, ChangeMembershipResponse>
 */
final readonly class ChangeMembershipUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private MembershipRepositoryInterface $memberships,
        private DecisionRecordRepositoryInterface $decisions,
        private TransactionInterface $transaction,
        private MembershipPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ChangeMembershipRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws MembershipNotFoundException
     * @throws InvalidMembershipChangeException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ChangeMembershipResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $membership = $this->memberships->get(MembershipId::make($request->membershipId, $this->idValidator));
        } catch (InvalidValueException) {
            throw MembershipNotFoundException::withId($request->membershipId);
        }
        $this->accessControl->require($actor, $membership->structureId(), HabilitationRole::Admin);
        if ($actor->id()->equals($membership->accountId())) {
            throw ActionNotAllowedException::selfGrant();
        }
        if (null === $request->category && null === $request->status) {
            throw InvalidMembershipChangeException::nothingToChange();
        }

        $now = $this->clock->now();
        $records = [];
        if (null !== $request->category) {
            $category = MembershipCategory::tryFrom($request->category) ?? throw new InvalidValueException('Unknown membership category.');
            $previous = $membership->category();
            if ($previous !== $category) {
                $membership->changeCategory($category);
                $records[] = DecisionRecord::membershipChanged(DecisionRecordId::make($this->idGenerator->generate()), DecisionKind::MembershipCategoryChanged, $membership, $previous->value, $category->value, $actor->id(), $now);
            }
        }
        if (null !== $request->status) {
            $status = MembershipStatus::tryFrom($request->status) ?? throw new InvalidValueException('The status must be active, suspended or ended.');
            $previous = $membership->status();
            $membership->changeStatus($status);
            $records[] = DecisionRecord::membershipChanged(DecisionRecordId::make($this->idGenerator->generate()), DecisionKind::ofMembershipStatus($status), $membership, $previous->value, $status->value, $actor->id(), $now);
        }
        $this->transaction->run(function () use ($membership, $records): void {
            $this->memberships->save($membership);
            foreach ($records as $record) {
                $this->decisions->add($record);
            }
        });

        return new ChangeMembershipResponse($this->presenter->present($membership));
    }
}
