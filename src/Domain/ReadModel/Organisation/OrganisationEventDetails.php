<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Organisation;

final readonly class OrganisationEventDetails
{
    public function __construct(
        public string $kind,
        public ?string $subjectName,
        public ?string $note,
        public string $actorName,
        public \DateTimeImmutable $occurredAt,
    ) {}
}
