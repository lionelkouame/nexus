<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\GetPlanReport;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Improvement\PlanReport;

final readonly class GetPlanReportResponse implements UseCaseResponseInterface
{
    public function __construct(
        public PlanReport $readModel,
    ) {}
}
