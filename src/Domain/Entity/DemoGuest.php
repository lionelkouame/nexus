<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Demonstration\InvalidDemoException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Demonstration\DemoGameId;
use App\Domain\ValueObject\Demonstration\DemoGuestId;
use App\Domain\ValueObject\Shared\Day;

/**
 * The access of a named person to one demonstration, between two real days. It gives the right to
 * play, nothing else in the platform, and stops as soon as it is revoked.
 */
final class DemoGuest
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private ?\DateTimeImmutable $revokedAt = null;

    /**
     * @throws InvalidDemoException
     */
    public function __construct(
        private DemoGuestId $id,
        private DemoGameId $gameId,
        private AccountId $accountId,
        private Day $startsOn,
        private Day $endsOn,
        private AccountId $invitedBy,
        private \DateTimeImmutable $invitedAt,
    ) {
        if ($startsOn->isBefore(Day::of($invitedAt)) || $endsOn->isBefore($startsOn) || $startsOn->daysUntil($endsOn) > 90) {
            throw InvalidDemoException::guestDates();
        }
    }

    /**
     * @throws InvalidDemoException
     */
    public function revoke(\DateTimeImmutable $now): void
    {
        if (null !== $this->revokedAt) {
            throw InvalidDemoException::alreadyRevoked();
        }
        $this->revokedAt = $now;
    }

    public function isInForceAt(\DateTimeImmutable $now): bool
    {
        return $this->isOpenAt($now) && !$this->startsOn->isAfter(Day::of($now));
    }

    /**
     * In force, or still to come.
     */
    public function isOpenAt(\DateTimeImmutable $now): bool
    {
        return null === $this->revokedAt && !$this->endsOn->isBefore(Day::of($now));
    }

    public function id(): DemoGuestId
    {
        return $this->id;
    }

    public function gameId(): DemoGameId
    {
        return $this->gameId;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function startsOn(): Day
    {
        return $this->startsOn;
    }

    public function endsOn(): Day
    {
        return $this->endsOn;
    }

    public function invitedBy(): AccountId
    {
        return $this->invitedBy;
    }

    public function invitedAt(): \DateTimeImmutable
    {
        return $this->invitedAt;
    }

    public function revokedAt(): ?\DateTimeImmutable
    {
        return $this->revokedAt;
    }
}
