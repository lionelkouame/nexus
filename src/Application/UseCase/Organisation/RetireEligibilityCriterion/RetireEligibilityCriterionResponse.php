<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RetireEligibilityCriterion;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Organisation\EligibilityCriterionDetails;

final readonly class RetireEligibilityCriterionResponse implements UseCaseResponseInterface
{
    public function __construct(
        public EligibilityCriterionDetails $readModel,
    ) {}
}
