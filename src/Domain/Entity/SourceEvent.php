<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\SourceEventId;
use App\Domain\ValueObject\Watch\SourceEventKind;
use App\Domain\ValueObject\Watch\WatchedSourceId;

/**
 * One step of the history of a watched source: who did what, when, on which change, and why.
 * Added to, never changed nor deleted.
 */
final class SourceEvent
{
    public function __construct(
        private SourceEventId $id,
        private WatchedSourceId $sourceId,
        private SourceEventKind $kind,
        private ?int $changeNumber,
        private ?Text $note,
        private AccountId $actorId,
        private \DateTimeImmutable $occurredAt,
    ) {}

    public function id(): SourceEventId
    {
        return $this->id;
    }

    public function sourceId(): WatchedSourceId
    {
        return $this->sourceId;
    }

    public function kind(): SourceEventKind
    {
        return $this->kind;
    }

    public function changeNumber(): ?int
    {
        return $this->changeNumber;
    }

    public function note(): ?Text
    {
        return $this->note;
    }

    public function actorId(): AccountId
    {
        return $this->actorId;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
