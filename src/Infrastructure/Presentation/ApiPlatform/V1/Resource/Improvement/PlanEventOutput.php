<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanEventDetails;

final readonly class PlanEventOutput
{
    public function __construct(
        public string $kind,
        public ?string $note,
        public string $actorName,
        public string $occurredAt,
    ) {}

    public static function fromReadModel(PlanEventDetails $event): self
    {
        return new self(
            $event->kind,
            $event->note,
            $event->actorName,
            $event->occurredAt->format(\DATE_ATOM),
        );
    }
}
