<?php

declare(strict_types=1);

namespace App\Application\Service\Security;

use App\Domain\Entity\Account;
use App\Domain\Exception\Account\AccountAlreadyExistsException;
use App\Domain\Exception\Account\IdentityChecksSuspendedException;
use App\Domain\Exception\Account\InvalidSecondFactorException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Security\OneTimePasswordInterface;

/**
 * Checks a second-factor code of an account: a one-time password of the authenticator
 * application, used once, or one of the single-use recovery codes. Wrong codes are counted on the
 * account, whatever the session or the address they come from: after a few in a row, the checks are
 * suspended (issue #151).
 */
final readonly class SecondFactorCheck
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private OneTimePasswordInterface $oneTimePasswords,
        private ClockInterface $clock,
    ) {}

    /**
     * On success the caller saves the account, with what it changes; a failure is saved here.
     *
     * @throws InvalidSecondFactorException
     * @throws IdentityChecksSuspendedException
     */
    public function verify(Account $account, string $code): void
    {
        $secret = $account->totpSecret() ?? throw InvalidSecondFactorException::notActive();
        $now = $this->clock->now();
        $account->assertIdentityChecksOpen($now);
        $step = $this->oneTimePasswords->matchingStep($secret, $code, $now);
        if (null === $step ? $account->useRecoveryCode($code) : $account->acceptTotpStep($step)) {
            $account->identityCheckPassed();

            return;
        }
        $account->identityCheckFailed($now);
        try {
            $this->accounts->save($account);
        } catch (AccountAlreadyExistsException) {
            throw new \LogicException('An existing account cannot conflict with itself.');
        }
        throw InvalidSecondFactorException::invalidCode();
    }
}
