<?php

declare(strict_types=1);

namespace App\Application\UseCase\Membership\DecideApplication;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Entity\Habilitation;
use App\Domain\Entity\Membership;
use App\Domain\Event\Membership\MembershipApplicationDecided;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Membership\ApplicationAlreadyDecidedException;
use App\Domain\Exception\Membership\MembershipApplicationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Event\DomainEventPublisherInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\MembershipApplicationRepositoryInterface;
use App\Domain\Port\Repository\MembershipRepositoryInterface;
use App\Domain\ReadModel\Membership\MembershipApplicationDetails;
use App\Domain\ValueObject\Decision\DecisionRecordId;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Membership\MembershipApplicationId;
use App\Domain\ValueObject\Membership\MembershipId;

/**
 * An administrator of the structure accepts (the applicant becomes a member) or rejects an application.
 * Acceptance creates the membership, active in the "volunteer" category (LOT 01, step 3), and the
 * existing access of a member in the structure; any further role remains a separate decision.
 *
 * @implements UseCaseInterface<DecideApplicationRequest, DecideApplicationResponse>
 */
final readonly class DecideApplicationUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private AccountRepositoryInterface $accounts,
        private MembershipApplicationRepositoryInterface $applications,
        private HabilitationRepositoryInterface $habilitations,
        private MembershipRepositoryInterface $memberships,
        private DecisionRecordRepositoryInterface $decisions,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
        private DomainEventPublisherInterface $events,
    ) {}

    /**
     * @param DecideApplicationRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws MembershipApplicationNotFoundException
     * @throws ApplicationAlreadyDecidedException
     * @throws AccountNotFoundException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): DecideApplicationResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $application = $this->applications->get(MembershipApplicationId::make($request->applicationId));
        } catch (InvalidValueException) {
            throw MembershipApplicationNotFoundException::withId($request->applicationId);
        }
        $this->accessControl->require($actor, $application->structureId(), HabilitationRole::Admin);
        if (!\in_array($request->decision, ['accept', 'reject'], true)) {
            throw new InvalidValueException('The decision must be "accept" or "reject".');
        }
        $now = $this->clock->now();
        $accepted = 'accept' === $request->decision;

        if ($accepted) {
            $application->accept($actor->id(), $now);
        } else {
            $application->reject($actor->id(), $now);
        }
        $this->transaction->run(function () use ($application, $accepted, $actor, $now): void {
            $this->applications->save($application);
            $this->decisions->add(DecisionRecord::membershipDecided(DecisionRecordId::make($this->idGenerator->generate()), $application->accountId(), $application->structureId(), $accepted, $actor->id(), $now));
            if ($accepted) {
                $membership = $this->memberships->find($application->accountId(), $application->structureId());
                if (null === $membership) {
                    $membership = Membership::start(MembershipId::make($this->idGenerator->generate()), $application->accountId(), $application->structureId(), $now);
                } else {
                    $membership->restart($now);
                }
                $this->memberships->save($membership);
            }
            if ($accepted && null === $this->habilitations->find($application->accountId(), $application->structureId())) {
                $this->habilitations->save(new Habilitation(HabilitationId::make($this->idGenerator->generate()), $application->accountId(), $application->structureId(), HabilitationRole::Member, $actor->id(), $now));
                $this->decisions->add(DecisionRecord::habilitationGranted(DecisionRecordId::make($this->idGenerator->generate()), $application->accountId(), $application->structureId(), null, HabilitationRole::Member, $actor->id(), $now));
            }
        });
        $this->events->publish(new MembershipApplicationDecided($application->id()->value(), $application->accountId()->value(), $application->structureId()->value(), $accepted, $now));

        return new DecideApplicationResponse(MembershipApplicationDetails::of($application, $this->accounts->get($application->accountId())));
    }
}
