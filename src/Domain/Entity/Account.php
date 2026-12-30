<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Account\IdentityChecksSuspendedException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Account\RecoveryCodes;
use App\Domain\ValueObject\Account\TotpSecret;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;

/**
 * The digital identity of a person in the ecosystem. A self-registered account
 * is pending until a human validates it; only an active account can sign in.
 * A platform administrator (ADESS International) administers the whole network.
 */
final class Account
{
    /** After this many failed identity checks in a row, the next ones are refused for a while. */
    public const int MAX_FAILED_CHECKS = 5;
    public const int CHECKS_SUSPENDED_FOR_MINUTES = 15;

    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;

    private ?\DateTimeImmutable $reviewedAt = null;

    /**
     * Changes each time the open sessions are revoked: a session opened under a former
     * generation is refused at its next request.
     */
    private int $sessionGeneration = 0;

    /** The secret of the active second factor (time-based one-time password), if any. */
    private ?TotpSecret $totpSecret = null;

    /** A secret proposed for activation, until the person confirms it with a valid code. */
    private ?TotpSecret $pendingTotpSecret = null;

    private ?RecoveryCodes $recoveryCodes = null;

    /** The last time step accepted, so that a one-time password is never used twice. */
    private int $lastTotpStep = 0;

    /** Wrong codes or passwords given in a row by a session that already knew the password. */
    private int $failedIdentityChecks = 0;

    private ?\DateTimeImmutable $identityChecksSuspendedUntil = null;

    private function __construct(
        private AccountId $id,
        private EmailAddress $email,
        private Label $displayName,
        private PasswordHash $passwordHash,
        private AccountStatus $status,
        private bool $platformAdmin,
        private LanguageCode $preferredLanguage,
        private \DateTimeImmutable $createdAt,
    ) {}

    public static function register(AccountId $id, EmailAddress $email, Label $displayName, PasswordHash $passwordHash, LanguageCode $preferredLanguage, \DateTimeImmutable $now): self
    {
        return new self($id, $email, $displayName, $passwordHash, AccountStatus::Pending, false, $preferredLanguage, $now);
    }

    /**
     * The first administrators are created from the command line: they are trusted and active at once.
     */
    public static function platformAdministrator(AccountId $id, EmailAddress $email, Label $displayName, PasswordHash $passwordHash, LanguageCode $preferredLanguage, \DateTimeImmutable $now): self
    {
        $account = new self($id, $email, $displayName, $passwordHash, AccountStatus::Active, true, $preferredLanguage, $now);
        $account->reviewedAt = $now;

        return $account;
    }

    /**
     * Closes every open session of the account (remote sign-out): they are refused at their next request.
     */
    public function revokeSessions(): void
    {
        ++$this->sessionGeneration;
    }

    public function changePassword(PasswordHash $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }

    public function sessionGeneration(): int
    {
        return $this->sessionGeneration;
    }

    /**
     * Proposes a second factor: it is active only once confirmed with a valid code.
     */
    public function proposeSecondFactor(TotpSecret $secret): void
    {
        $this->pendingTotpSecret = $secret;
    }

    /**
     * Activates the proposed second factor, confirmed with the code of time step $step.
     *
     * @throws InvalidValueException when no second factor was proposed
     */
    public function activateSecondFactor(int $step, RecoveryCodes $recoveryCodes): void
    {
        if (null === $this->pendingTotpSecret) {
            throw new InvalidValueException('No second factor was proposed.');
        }
        $this->totpSecret = $this->pendingTotpSecret;
        $this->pendingTotpSecret = null;
        $this->recoveryCodes = $recoveryCodes;
        $this->lastTotpStep = $step;
    }

    public function removeSecondFactor(): void
    {
        $this->totpSecret = null;
        $this->pendingTotpSecret = null;
        $this->recoveryCodes = null;
        $this->lastTotpStep = 0;
        $this->identityCheckPassed();
    }

    /**
     * To call before each check of a code or of the current password: while the checks are suspended,
     * even the right answer is refused, otherwise it could still be guessed.
     *
     * @throws IdentityChecksSuspendedException
     */
    public function assertIdentityChecksOpen(\DateTimeImmutable $now): void
    {
        if (null !== $this->identityChecksSuspendedUntil && $now < $this->identityChecksSuspendedUntil) {
            throw IdentityChecksSuspendedException::forMinutes(self::CHECKS_SUSPENDED_FOR_MINUTES);
        }
    }

    /**
     * Counts a wrong answer. From the last one allowed, every new wrong answer suspends the checks
     * again: only a right answer starts the count over, not the time that passes.
     */
    public function identityCheckFailed(\DateTimeImmutable $now): void
    {
        ++$this->failedIdentityChecks;
        if ($this->failedIdentityChecks >= self::MAX_FAILED_CHECKS) {
            $this->identityChecksSuspendedUntil = $now->modify(\sprintf('+%d minutes', self::CHECKS_SUSPENDED_FOR_MINUTES));
        }
    }

    public function identityCheckPassed(): void
    {
        $this->failedIdentityChecks = 0;
        $this->identityChecksSuspendedUntil = null;
    }

    /**
     * Accepts the one-time password of time step $step once: an older or reused step is refused.
     */
    public function acceptTotpStep(int $step): bool
    {
        if ($step <= $this->lastTotpStep) {
            return false;
        }
        $this->lastTotpStep = $step;

        return true;
    }

    /**
     * Uses a recovery code: true when it was valid, and it can no longer be used.
     */
    public function useRecoveryCode(string $code): bool
    {
        $left = $this->recoveryCodes?->without($code);
        if (null === $left) {
            return false;
        }
        $this->recoveryCodes = $left;

        return true;
    }

    public function hasSecondFactor(): bool
    {
        return null !== $this->totpSecret;
    }

    public function totpSecret(): ?TotpSecret
    {
        return $this->totpSecret;
    }

    public function pendingTotpSecret(): ?TotpSecret
    {
        return $this->pendingTotpSecret;
    }

    public function recoveryCodesLeft(): int
    {
        return null === $this->recoveryCodes ? 0 : \count($this->recoveryCodes);
    }

    public function isActive(): bool
    {
        return AccountStatus::Active === $this->status;
    }

    public function id(): AccountId
    {
        return $this->id;
    }

    public function email(): EmailAddress
    {
        return $this->email;
    }

    public function displayName(): Label
    {
        return $this->displayName;
    }

    public function passwordHash(): PasswordHash
    {
        return $this->passwordHash;
    }

    /**
     * Read by the workflow engine (marking store).
     */
    public function getStatus(): AccountStatus
    {
        return $this->status;
    }

    /**
     * Written by the workflow engine only: use cases go through WorkflowEngineInterface.
     *
     * @param array<mixed> $context
     */
    public function setStatus(AccountStatus $status, array $context = []): void
    {
        $this->status = $status;
    }

    public function markReviewed(\DateTimeImmutable $now): void
    {
        $this->reviewedAt = $now;
    }

    public function status(): AccountStatus
    {
        return $this->status;
    }

    public function isPlatformAdmin(): bool
    {
        return $this->platformAdmin;
    }

    public function preferredLanguage(): LanguageCode
    {
        return $this->preferredLanguage;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function reviewedAt(): ?\DateTimeImmutable
    {
        return $this->reviewedAt;
    }
}
