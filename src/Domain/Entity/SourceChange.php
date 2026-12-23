<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Watch\InvalidWatchException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\ChangeDates;
use App\Domain\ValueObject\Watch\ChangeNature;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\SourceChangeId;
use App\Domain\ValueObject\Watch\WatchedSourceId;

/**
 * A change that a person saw in a watched source: a numbered version of the reference. Its content
 * is validated by someone else than its author; its use as the active reference is a separate
 * decision. What it says never changes once reported: a correction is another change.
 */
final class SourceChange
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private ChangeStatus $status = ChangeStatus::ToVerify;
    private ?Day $publishedOn;
    private ?Day $inForceOn;
    private ?Day $appliesOn;
    private ?Day $transposedBy;

    public function __construct(
        private SourceChangeId $id,
        private WatchedSourceId $sourceId,
        private int $number,
        private ChangeNature $nature,
        private Label $reference,
        private Text $summary,
        private ?Text $limits,
        ChangeDates $dates,
        private AccountId $reportedBy,
        private \DateTimeImmutable $reportedAt,
    ) {
        $this->publishedOn = $dates->publishedOn;
        $this->inForceOn = $dates->inForceOn;
        $this->appliesOn = $dates->appliesOn;
        $this->transposedBy = $dates->transposedBy;
    }

    /**
     * @throws InvalidWatchException
     */
    public function validate(): void
    {
        $this->moveTo(ChangeStatus::Validated);
    }

    /**
     * @throws InvalidWatchException
     */
    public function reject(): void
    {
        $this->moveTo(ChangeStatus::Rejected);
    }

    /**
     * @throws InvalidWatchException when it is not validated, not a reference, or not in force yet
     */
    public function activate(\DateTimeImmutable $now): void
    {
        if (!$this->nature->mayBecomeAReference()) {
            throw InvalidWatchException::notAReference();
        }
        if (null !== $this->inForceOn && Day::of($now)->isBefore($this->inForceOn)) {
            throw InvalidWatchException::notInForceYet();
        }
        $this->moveTo(ChangeStatus::Active);
    }

    /**
     * A later change became the active reference.
     *
     * @throws InvalidWatchException
     */
    public function replace(): void
    {
        $this->moveTo(ChangeStatus::Replaced);
    }

    /**
     * Its validity can no longer be established, or its source is withdrawn.
     *
     * @throws InvalidWatchException
     */
    public function withdraw(): void
    {
        $this->moveTo(ChangeStatus::Withdrawn);
    }

    /**
     * @throws InvalidWatchException
     */
    private function moveTo(ChangeStatus $status): void
    {
        $allowed = match ($this->status) {
            ChangeStatus::ToVerify => [ChangeStatus::Validated, ChangeStatus::Rejected],
            ChangeStatus::Validated => [ChangeStatus::Active, ChangeStatus::Withdrawn],
            ChangeStatus::Active => [ChangeStatus::Replaced, ChangeStatus::Withdrawn],
            ChangeStatus::Replaced, ChangeStatus::Rejected, ChangeStatus::Withdrawn => [],
        };
        if (!\in_array($status, $allowed, true)) {
            throw InvalidWatchException::changeTransition($this->status->value, $status->value);
        }
        $this->status = $status;
    }

    public function id(): SourceChangeId
    {
        return $this->id;
    }

    public function sourceId(): WatchedSourceId
    {
        return $this->sourceId;
    }

    public function number(): int
    {
        return $this->number;
    }

    public function nature(): ChangeNature
    {
        return $this->nature;
    }

    public function reference(): Label
    {
        return $this->reference;
    }

    public function summary(): Text
    {
        return $this->summary;
    }

    public function limits(): ?Text
    {
        return $this->limits;
    }

    public function dates(): ChangeDates
    {
        return new ChangeDates($this->publishedOn, $this->inForceOn, $this->appliesOn, $this->transposedBy);
    }

    public function reportedBy(): AccountId
    {
        return $this->reportedBy;
    }

    public function reportedAt(): \DateTimeImmutable
    {
        return $this->reportedAt;
    }

    public function status(): ChangeStatus
    {
        return $this->status;
    }
}
