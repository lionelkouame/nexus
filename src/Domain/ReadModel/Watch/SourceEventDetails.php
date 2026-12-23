<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Watch;

use App\Domain\Entity\SourceEvent;

final readonly class SourceEventDetails
{
    public function __construct(
        public string $kind,
        public ?int $changeNumber,
        public ?string $note,
        public string $actorName,
        public \DateTimeImmutable $occurredAt,
    ) {}

    public static function of(SourceEvent $event, string $actorName): self
    {
        return new self($event->kind()->value, $event->changeNumber(), $event->note()?->value(), $actorName, $event->occurredAt());
    }
}
