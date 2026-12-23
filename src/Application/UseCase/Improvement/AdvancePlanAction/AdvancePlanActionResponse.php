<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\AdvancePlanAction;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Improvement\PlanActionDetails;

final readonly class AdvancePlanActionResponse implements UseCaseResponseInterface
{
    public function __construct(
        public PlanActionDetails $readModel,
    ) {}
}
