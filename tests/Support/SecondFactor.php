<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Entity\Account;
use App\Domain\ValueObject\Account\RecoveryCodes;
use App\Domain\ValueObject\Account\TotpSecret;

/**
 * Gives an account built in a unit test an active second factor, mandatory for administrative
 * accounts and privileged accesses (issue #121).
 */
final class SecondFactor
{
    public const string RECOVERY_CODE = 'AAAAA-BBBBB';

    public static function enrol(Account $account): Account
    {
        $account->proposeSecondFactor(new TotpSecret('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'));
        $account->activateSecondFactor(1, RecoveryCodes::fromPlainCodes([self::RECOVERY_CODE]));

        return $account;
    }
}
