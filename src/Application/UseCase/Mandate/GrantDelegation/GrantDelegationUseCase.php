<?php

declare(strict_types=1);

namespace App\Application\UseCase\Mandate\GrantDelegation;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Application\Service\Security\MandatePresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Entity\Delegation;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Mandate\InvalidMandateException;
use App\Domain\Exception\Mandate\MandateAlreadyExistsException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\Port\Repository\MandateRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Decision\DecisionKind;
use App\Domain\ValueObject\Decision\DecisionRecordId;
use App\Domain\ValueObject\Mandate\DelegationId;
use App\Domain\ValueObject\Mandate\Power;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The holder of a mandate expressly delegates one of its powers to another person, for a stated
 * object and a limited time, from a proof whose reference is kept. Only who holds the power by
 * mandate delegates it: a delegate does not delegate in turn, and no technical role does either.
 *
 * @implements UseCaseInterface<GrantDelegationRequest, GrantDelegationResponse>
 */
final readonly class GrantDelegationUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private CompetentAuthority $authority,
        private AccountRepositoryInterface $accounts,
        private StructureRepositoryInterface $structures,
        private MandateRepositoryInterface $mandates,
        private DecisionRecordRepositoryInterface $decisions,
        private TransactionInterface $transaction,
        private MandatePresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param GrantDelegationRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidMandateException
     * @throws MandateAlreadyExistsException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): GrantDelegationResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $power = Power::tryFrom($request->power) ?? throw InvalidMandateException::unknownPower();
        $mandate = $this->authority->mandateGiving($actor, $structure->id(), $power) ?? throw ActionNotAllowedException::competentAuthorityOnly();
        // Delegating a power is exercising it: it takes the second factor, like any privileged act.
        if (!$actor->hasSecondFactor()) {
            throw ActionNotAllowedException::secondFactorRequired();
        }

        $delegate = str_contains($request->delegate, '@')
            ? ($this->accounts->findByEmail(new EmailAddress($request->delegate)) ?? throw AccountNotFoundException::withEmail())
            : $this->accounts->get(AccountId::make($request->delegate, $this->idValidator));
        if (!$delegate->isActive()) {
            throw InvalidMandateException::inactiveAccount();
        }
        $now = $this->clock->now();
        $delegation = Delegation::grant(
            DelegationId::make($this->idGenerator->generate()),
            $mandate,
            $delegate->id(),
            $power,
            new Label($request->object, 190),
            new Label($request->reference, 190),
            new Day($request->startsOn),
            new Day($request->endsOn),
            $now,
        );
        foreach ($this->mandates->delegationsTo($delegate->id()) as $existing) {
            if ($existing->structureId()->equals($structure->id()) && $existing->power() === $power && !\in_array($existing->statusAt($now), ['revoked', 'expired'], true)) {
                throw MandateAlreadyExistsException::sameDelegation();
            }
        }
        $record = DecisionRecord::delegation(DecisionRecordId::make($this->idGenerator->generate()), DecisionKind::DelegationGranted, $delegation, $actor->id(), $now);
        $this->transaction->run(function () use ($delegation, $record): void {
            $this->mandates->saveDelegation($delegation);
            $this->decisions->add($record);
        });

        return new GrantDelegationResponse($this->presenter->delegation($delegation));
    }
}
