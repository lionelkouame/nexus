<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use App\Domain\ReadModel\Organisation\OrganisationEventDetails;

final readonly class OrganisationEventOutput
{
    public function __construct(
        public string $kind,
        public ?string $subjectName,
        public ?string $note,
        public string $actorName,
        public string $occurredAt,
    ) {}

    public static function fromReadModel(OrganisationEventDetails $event): self
    {
        return new self(
            $event->kind,
            $event->subjectName,
            $event->note,
            $event->actorName,
            $event->occurredAt->format(\DATE_ATOM),
        );
    }
}
