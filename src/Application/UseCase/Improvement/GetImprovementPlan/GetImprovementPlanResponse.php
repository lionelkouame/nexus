<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\GetImprovementPlan;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Improvement\ImprovementPlan;

final readonly class GetImprovementPlanResponse implements UseCaseResponseInterface
{
    public function __construct(
        public ImprovementPlan $readModel,
    ) {}
}
