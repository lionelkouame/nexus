<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RetireEligibilityCriterion;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class RetireEligibilityCriterionRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $criterionId,
    ) {}
}
