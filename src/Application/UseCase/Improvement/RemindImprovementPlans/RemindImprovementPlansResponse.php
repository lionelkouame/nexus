<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\RemindImprovementPlans;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Preference\RunReport;

final readonly class RemindImprovementPlansResponse implements UseCaseResponseInterface
{
    public function __construct(
        public RunReport $readModel,
    ) {}
}
