<?php

declare(strict_types=1);

namespace App\Application\UseCase\Account\DeactivateSecondFactor;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Application\Service\Security\SecondFactorCheck;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Exception\Account\AccountAlreadyExistsException;
use App\Domain\Exception\Account\IdentityChecksSuspendedException;
use App\Domain\Exception\Account\InvalidSecondFactorException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\ReadModel\Account\AccountDetails;
use App\Domain\ValueObject\Decision\DecisionRecordId;

/**
 * A person deactivates their second factor, proving it with a valid code. An administrative
 * account (platform or structure) and a person who holds a power, by mandate or by delegation,
 * are bound to it: they do not deactivate it (complement of 14 December 2026, Q4). The open
 * sessions of the account are closed; the presentation layer keeps the one that made the change
 * (issue #152).
 *
 * @implements UseCaseInterface<DeactivateSecondFactorRequest, DeactivateSecondFactorResponse>
 */
final readonly class DeactivateSecondFactorUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private AccountRepositoryInterface $accounts,
        private SecondFactorCheck $check,
        private CompetentAuthority $authority,
        private DecisionRecordRepositoryInterface $decisions,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param DeactivateSecondFactorRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws InvalidSecondFactorException
     * @throws IdentityChecksSuspendedException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): DeactivateSecondFactorResponse
    {
        $account = $this->accessControl->actor($request->actorId);
        if ($this->accessControl->isAdministrative($account) || $this->authority->holdsAnyPower($account)) {
            throw ActionNotAllowedException::secondFactorMandatory();
        }
        $this->check->verify($account, $request->code);
        $account->removeSecondFactor();
        $account->revokeSessions();
        $record = DecisionRecord::secondFactorDeactivated(DecisionRecordId::make($this->idGenerator->generate()), $account->id(), $this->clock->now());
        try {
            $this->transaction->run(function () use ($account, $record): void {
                $this->accounts->save($account);
                $this->decisions->add($record);
            });
        } catch (AccountAlreadyExistsException) {
            throw new \LogicException('An existing account cannot conflict with itself.');
        }

        return new DeactivateSecondFactorResponse(AccountDetails::fromAccount($account));
    }
}
