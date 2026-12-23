<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Application\UseCase\Account\CreatePlatformAdmin\CreatePlatformAdminRequest;
use App\Application\UseCase\Account\CreatePlatformAdmin\CreatePlatformAdminUseCase;
use App\Application\UseCase\Account\RegisterAccount\RegisterAccountRequest;
use App\Application\UseCase\Account\RegisterAccount\RegisterAccountUseCase;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\RecoveryCodes;
use App\Domain\ValueObject\Account\TotpSecret;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Infrastructure\Security\Symfony\SecurityUser;

/**
 * Creates accounts in a given state for API tests and Behat scenarios.
 */
final readonly class AccountFactory
{
    public const string PASSWORD = 'mot-de-passe-solide';

    public function __construct(
        private RegisterAccountUseCase $register,
        private CreatePlatformAdminUseCase $createAdmin,
        private AccountRepositoryInterface $accounts,
    ) {}

    /**
     * A platform administrator is given a second factor, mandatory for their role (issue #121),
     * unless $secondFactor says otherwise.
     *
     * @return string the account id
     */
    public function create(string $email, string $name = 'Membre ADESS', string $status = 'active', bool $platformAdmin = false, ?bool $secondFactor = null): string
    {
        if ($platformAdmin) {
            $id = $this->createAdmin->execute(new CreatePlatformAdminRequest($email, $name, self::PASSWORD))->readModel->id;
            if ($secondFactor ?? true) {
                $this->withSecondFactor($email);
            }

            return $id;
        }
        $id = $this->register->execute(new RegisterAccountRequest($email, $name, self::PASSWORD))->readModel->id;
        $wanted = AccountStatus::from($status);
        if (AccountStatus::Pending !== $wanted) {
            $account = $this->accounts->get(AccountId::make($id));
            $account->setStatus($wanted);
            $this->accounts->save($account);
        }
        if (true === $secondFactor) {
            $this->withSecondFactor($email);
        }

        return $id;
    }

    /**
     * Gives the account an active second factor, as if confirmed in an authenticator application.
     */
    public function withSecondFactor(string $email): void
    {
        $account = $this->accounts->findByEmail(new EmailAddress($email)) ?? throw new \LogicException('Unknown account.');
        if ($account->hasSecondFactor()) {
            return;
        }
        $account->proposeSecondFactor(new TotpSecret('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'));
        $account->activateSecondFactor(1, RecoveryCodes::fromPlainCodes(['AAAAA-BBBBB']));
        $this->accounts->save($account);
    }

    public function securityUser(string $email): SecurityUser
    {
        $account = $this->accounts->findByEmail(new EmailAddress($email)) ?? throw new \LogicException('Unknown account.');

        return SecurityUser::fromAccount($account);
    }
}
