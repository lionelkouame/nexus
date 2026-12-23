<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch;

use App\Domain\ReadModel\Watch\SourceEventDetails;

final readonly class SourceEventOutput
{
    public function __construct(
        public string $kind,
        public ?int $changeNumber,
        public ?string $note,
        public string $actorName,
        public string $occurredAt,
    ) {}

    public static function fromReadModel(SourceEventDetails $event): self
    {
        return new self($event->kind, $event->changeNumber, $event->note, $event->actorName, $event->occurredAt->format(\DATE_ATOM));
    }
}
