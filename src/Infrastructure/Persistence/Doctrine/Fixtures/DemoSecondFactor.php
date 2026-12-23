<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Domain\Exception\DomainException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\RecoveryCodes;
use App\Domain\ValueObject\Account\TotpSecret;

/**
 * Gives a demo account the second factor that its administrative role or its power makes
 * mandatory (issue #121). The key and the recovery codes are public demo values, documented in
 * docs/functional/README.md: they protect nothing and exist in the development data only.
 */
final readonly class DemoSecondFactor
{
    public const string SECRET = 'ADESSDEMO2627ADESSDEMO2627ADESSD';
    public const array RECOVERY_CODES = ['DEMO1-ADESS', 'DEMO2-ADESS', 'DEMO3-ADESS', 'DEMO4-ADESS', 'DEMO5-ADESS', 'DEMO6-ADESS', 'DEMO7-ADESS', 'DEMO8-ADESS'];

    public function __construct(
        private AccountRepositoryInterface $accounts,
    ) {}

    /**
     * @throws DomainException
     */
    public function enrol(string $accountId): void
    {
        $account = $this->accounts->get(AccountId::make($accountId));
        $account->proposeSecondFactor(new TotpSecret(self::SECRET));
        $account->activateSecondFactor(0, RecoveryCodes::fromPlainCodes(self::RECOVERY_CODES));
        $this->accounts->save($account);
    }
}
