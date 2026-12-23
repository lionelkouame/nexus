<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Watch\InvalidWatchException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Watch\CheckFrequency;
use App\Domain\ValueObject\Watch\SourceAddress;
use App\Domain\ValueObject\Watch\SourceStatus;
use App\Domain\ValueObject\Watch\WatchedSourceId;

/**
 * An official source that a structure follows (LOT 04, § 3). It is checked by people, at the
 * chosen frequency, once authorised. A check that could not read the source is a failed check: the
 * source stays to be checked, and nothing is said about its content.
 */
final class WatchedSource
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private SourceStatus $status = SourceStatus::Proposed;
    private int $lastChangeNumber = 0;
    private ?\DateTimeImmutable $lastCheckedAt = null;
    private bool $lastCheckFailed = false;
    private ?Day $nextCheckOn = null;

    public function __construct(
        private WatchedSourceId $id,
        private StructureId $structureId,
        private Label $name,
        private Label $publisher,
        private SourceAddress $address,
        private Label $territory,
        private CheckFrequency $frequency,
        private AccountId $proposedBy,
        private \DateTimeImmutable $createdAt,
    ) {}

    /**
     * @throws InvalidWatchException
     */
    public function authorise(\DateTimeImmutable $now): void
    {
        if (SourceStatus::Proposed !== $this->status) {
            throw InvalidWatchException::sourceTransition($this->status->value, SourceStatus::Authorised->value);
        }
        $this->status = SourceStatus::Authorised;
        $this->nextCheckOn = Day::of($now);
    }

    /**
     * @throws InvalidWatchException
     */
    public function withdraw(): void
    {
        if (SourceStatus::Withdrawn === $this->status) {
            throw InvalidWatchException::sourceTransition($this->status->value, SourceStatus::Withdrawn->value);
        }
        $this->status = SourceStatus::Withdrawn;
        $this->nextCheckOn = null;
    }

    /**
     * @throws InvalidWatchException
     */
    public function recordCheck(bool $reachable, \DateTimeImmutable $now): void
    {
        $this->requireAuthorised();
        $this->lastCheckedAt = $now;
        $this->lastCheckFailed = !$reachable;
        if ($reachable) {
            $this->nextCheckOn = $this->frequency->nextAfter($now);
        }
    }

    /**
     * The number of the next change. Taking it changes the source, so two changes reported at the
     * same moment cannot both be saved (ADR 0024).
     *
     * @throws InvalidWatchException
     */
    public function takeNextChangeNumber(): int
    {
        $this->requireAuthorised();

        return ++$this->lastChangeNumber;
    }

    /**
     * @throws InvalidWatchException
     */
    public function requireAuthorised(): void
    {
        if (!$this->isAuthorised()) {
            throw InvalidWatchException::sourceNotAuthorised();
        }
    }

    public function isAuthorised(): bool
    {
        return SourceStatus::Authorised === $this->status;
    }

    public function isDueAt(\DateTimeImmutable $now): bool
    {
        return null !== $this->nextCheckOn && !Day::of($now)->isBefore($this->nextCheckOn);
    }

    public function id(): WatchedSourceId
    {
        return $this->id;
    }

    public function structureId(): StructureId
    {
        return $this->structureId;
    }

    public function name(): Label
    {
        return $this->name;
    }

    public function publisher(): Label
    {
        return $this->publisher;
    }

    public function address(): SourceAddress
    {
        return $this->address;
    }

    public function territory(): Label
    {
        return $this->territory;
    }

    public function frequency(): CheckFrequency
    {
        return $this->frequency;
    }

    public function proposedBy(): AccountId
    {
        return $this->proposedBy;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function status(): SourceStatus
    {
        return $this->status;
    }

    public function lastCheckedAt(): ?\DateTimeImmutable
    {
        return $this->lastCheckedAt;
    }

    public function lastCheckFailed(): bool
    {
        return $this->lastCheckFailed;
    }

    public function nextCheckOn(): ?Day
    {
        return $this->nextCheckOn;
    }
}
