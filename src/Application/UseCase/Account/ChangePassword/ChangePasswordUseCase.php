<?php

declare(strict_types=1);

namespace App\Application\UseCase\Account\ChangePassword;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Account;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Exception\Account\AccountAlreadyExistsException;
use App\Domain\Exception\Account\IdentityChecksSuspendedException;
use App\Domain\Exception\Account\InvalidPasswordChangeException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\Port\Security\PasswordHasherInterface;
use App\Domain\ReadModel\Account\AccountDetails;
use App\Domain\ValueObject\Account\PlainPassword;
use App\Domain\ValueObject\Decision\DecisionRecordId;

/**
 * A person changes their password, proving who they are with the current one (issue #153). The open
 * sessions of the account are closed; the presentation layer keeps the one that made the change. The
 * change is kept in the account history, without any password. Wrong current passwords count like
 * wrong second-factor codes: an open session does not allow guessing the password.
 *
 * @implements UseCaseInterface<ChangePasswordRequest, ChangePasswordResponse>
 */
final readonly class ChangePasswordUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private AccountRepositoryInterface $accounts,
        private PasswordHasherInterface $passwordHasher,
        private DecisionRecordRepositoryInterface $decisions,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ChangePasswordRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws IdentityChecksSuspendedException
     * @throws InvalidPasswordChangeException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): ChangePasswordResponse
    {
        $account = $this->accessControl->actor($request->actorId);
        $new = new PlainPassword($request->newPassword);
        $now = $this->clock->now();
        $account->assertIdentityChecksOpen($now);
        if (!$this->passwordHasher->verify($account->passwordHash(), $request->currentPassword)) {
            $account->identityCheckFailed($now);
            $this->save($account);
            throw InvalidPasswordChangeException::wrongCurrentPassword();
        }
        if ($request->currentPassword === $new->value()) {
            throw InvalidPasswordChangeException::samePassword();
        }

        $account->identityCheckPassed();
        $account->changePassword($this->passwordHasher->hash($new));
        $account->revokeSessions();
        $this->save($account, DecisionRecord::passwordChanged(DecisionRecordId::make($this->idGenerator->generate()), $account->id(), $now));

        return new ChangePasswordResponse(AccountDetails::fromAccount($account));
    }

    private function save(Account $account, ?DecisionRecord $record = null): void
    {
        try {
            $this->transaction->run(function () use ($account, $record): void {
                $this->accounts->save($account);
                if (null !== $record) {
                    $this->decisions->add($record);
                }
            });
        } catch (AccountAlreadyExistsException) {
            throw new \LogicException('An existing account cannot conflict with itself.');
        }
    }
}
