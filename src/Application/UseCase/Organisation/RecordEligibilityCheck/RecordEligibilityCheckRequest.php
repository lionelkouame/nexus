<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RecordEligibilityCheck;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class RecordEligibilityCheckRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
        public string $criterionId,
        public bool $met,
        public string $reference,
        public ?string $validUntil = null,
    ) {}
}
