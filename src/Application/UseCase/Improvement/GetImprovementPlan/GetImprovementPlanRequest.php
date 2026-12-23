<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\GetImprovementPlan;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class GetImprovementPlanRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
    ) {}
}
