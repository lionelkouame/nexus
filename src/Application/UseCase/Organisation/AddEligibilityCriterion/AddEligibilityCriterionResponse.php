<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\AddEligibilityCriterion;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Organisation\EligibilityCriterionDetails;

final readonly class AddEligibilityCriterionResponse implements UseCaseResponseInterface
{
    public function __construct(
        public EligibilityCriterionDetails $readModel,
    ) {}
}
