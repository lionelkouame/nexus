<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Account;
use App\Domain\Exception\Account\IdentityChecksSuspendedException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Account\RecoveryCodes;
use App\Domain\ValueObject\Account\TotpSecret;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use PHPUnit\Framework\TestCase;

final class AccountSecondFactorTest extends TestCase
{
    public function testAProposedSecondFactorIsActiveOnlyOnceConfirmed(): void
    {
        $account = self::account();
        $account->proposeSecondFactor(new TotpSecret('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'));

        self::assertFalse($account->hasSecondFactor());
        $account->activateSecondFactor(100, RecoveryCodes::fromPlainCodes(['AAAAA-BBBBB', 'CCCCC-DDDDD']));
        self::assertTrue($account->hasSecondFactor());
        self::assertNull($account->pendingTotpSecret());
        self::assertSame(2, $account->recoveryCodesLeft());
    }

    public function testNothingIsActivatedWithoutAProposal(): void
    {
        $this->expectException(InvalidValueException::class);
        self::account()->activateSecondFactor(100, RecoveryCodes::fromPlainCodes(['AAAAA-BBBBB']));
    }

    public function testAOneTimePasswordIsNeverAcceptedTwice(): void
    {
        $account = self::active();

        self::assertFalse($account->acceptTotpStep(100), 'The step used to confirm the activation.');
        self::assertTrue($account->acceptTotpStep(101));
        self::assertFalse($account->acceptTotpStep(101), 'A replayed code is refused.');
        self::assertFalse($account->acceptTotpStep(99), 'An older code is refused.');
    }

    public function testARecoveryCodeIsUsedOnce(): void
    {
        $account = self::active();

        self::assertTrue($account->useRecoveryCode('aaaaa bbbbb'), 'Case, spaces and dashes do not matter.');
        self::assertFalse($account->useRecoveryCode('AAAAA-BBBBB'));
        self::assertFalse($account->useRecoveryCode('ZZZZZ-ZZZZZ'));
        self::assertSame(1, $account->recoveryCodesLeft());
    }

    public function testWrongAnswersInARowSuspendTheChecksForAWhile(): void
    {
        $account = self::active();
        $now = new \DateTimeImmutable('2026-12-30 10:00');
        for ($i = 1; $i < Account::MAX_FAILED_CHECKS; ++$i) {
            $account->identityCheckFailed($now);
        }
        $account->assertIdentityChecksOpen($now);
        $account->identityCheckFailed($now);
        self::assertTrue(self::suspended($account, $now));
        self::assertTrue(self::suspended($account, $now->modify('+14 minutes')));

        $later = $now->modify('+15 minutes');
        self::assertFalse(self::suspended($account, $later));
        $account->identityCheckFailed($later);
        self::assertTrue(self::suspended($account, $later), 'Time alone does not give five new attempts.');

        $account->identityCheckPassed();
        $account->identityCheckFailed($later);
        self::assertFalse(self::suspended($account, $later), 'A right answer starts the count over.');
    }

    private static function suspended(Account $account, \DateTimeImmutable $now): bool
    {
        try {
            $account->assertIdentityChecksOpen($now);
        } catch (IdentityChecksSuspendedException) {
            return true;
        }

        return false;
    }

    public function testRemovingTheSecondFactorForgetsItsSecretAndCodes(): void
    {
        $account = self::active();
        $account->removeSecondFactor();

        self::assertFalse($account->hasSecondFactor());
        self::assertSame(0, $account->recoveryCodesLeft());
        self::assertFalse($account->useRecoveryCode('CCCCC-DDDDD'));
    }

    public function testStoredFingerprintsAreChecked(): void
    {
        $codes = RecoveryCodes::fromPlainCodes(['AAAAA-BBBBB']);
        self::assertCount(1, RecoveryCodes::fromString((string) $codes));
        self::assertCount(0, RecoveryCodes::fromString(''));

        $this->expectException(InvalidValueException::class);
        RecoveryCodes::fromString('not-a-fingerprint');
    }

    private static function active(): Account
    {
        $account = self::account();
        $account->proposeSecondFactor(new TotpSecret('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'));
        $account->activateSecondFactor(100, RecoveryCodes::fromPlainCodes(['AAAAA-BBBBB', 'CCCCC-DDDDD']));

        return $account;
    }

    private static function account(): Account
    {
        return Account::register(AccountId::make('lea'), new EmailAddress('lea@adess.test'), new Label('Léa'), new PasswordHash('h'), new LanguageCode('fr'), new \DateTimeImmutable());
    }
}
