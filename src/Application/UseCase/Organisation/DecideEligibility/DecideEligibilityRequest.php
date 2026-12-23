<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\DecideEligibility;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class DecideEligibilityRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
        public bool $eligible,
        public ?string $reason = null,
    ) {}
}
