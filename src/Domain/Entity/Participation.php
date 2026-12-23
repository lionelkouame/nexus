<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Mission\ParticipationId;
use App\Domain\ValueObject\Mission\ParticipationStatus;

/**
 * A member applying to, then assigned to, a mission. A coordinator may also assign a member directly.
 */
final class Participation
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;

    private ?AccountId $assignedBy = null;
    private ?\DateTimeImmutable $assignedAt = null;
    private ?\DateTimeImmutable $remindedAt = null;

    private function __construct(
        private ParticipationId $id,
        private MissionId $missionId,
        private AccountId $accountId,
        private ParticipationStatus $status,
        private \DateTimeImmutable $createdAt,
    ) {}

    public static function apply(ParticipationId $id, MissionId $missionId, AccountId $accountId, \DateTimeImmutable $now): self
    {
        return new self($id, $missionId, $accountId, ParticipationStatus::Applied, $now);
    }

    public static function assignDirectly(ParticipationId $id, MissionId $missionId, AccountId $accountId, AccountId $coordinator, \DateTimeImmutable $now): self
    {
        $participation = new self($id, $missionId, $accountId, ParticipationStatus::Applied, $now);
        $participation->assign($coordinator, $now);

        return $participation;
    }

    /**
     * Assigning an already assigned member changes nothing.
     */
    public function assign(AccountId $coordinator, \DateTimeImmutable $now): void
    {
        if ($this->isAssigned()) {
            return;
        }
        $this->status = ParticipationStatus::Assigned;
        $this->assignedBy = $coordinator;
        $this->assignedAt = $now;
    }

    /**
     * The member takes no further part; nothing more is asked of them.
     */
    public function withdraw(): void
    {
        $this->status = ParticipationStatus::Withdrawn;
    }

    /**
     * A member who withdrew volunteers again: they wait for a coordinator, as the first time.
     */
    public function applyAgain(): void
    {
        $this->status = ParticipationStatus::Applied;
        $this->assignedBy = null;
        $this->assignedAt = null;
        $this->remindedAt = null;
    }

    public function isWithdrawn(): bool
    {
        return ParticipationStatus::Withdrawn === $this->status;
    }

    /**
     * Records that the volunteer was reminded of the due date; returns false when already done.
     */
    public function remind(\DateTimeImmutable $now): bool
    {
        if (!$this->isAssigned() || null !== $this->remindedAt) {
            return false;
        }
        $this->remindedAt = $now;

        return true;
    }

    public function isAssigned(): bool
    {
        return ParticipationStatus::Assigned === $this->status;
    }

    public function id(): ParticipationId
    {
        return $this->id;
    }

    public function missionId(): MissionId
    {
        return $this->missionId;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function status(): ParticipationStatus
    {
        return $this->status;
    }

    public function assignedBy(): ?AccountId
    {
        return $this->assignedBy;
    }

    public function assignedAt(): ?\DateTimeImmutable
    {
        return $this->assignedAt;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
