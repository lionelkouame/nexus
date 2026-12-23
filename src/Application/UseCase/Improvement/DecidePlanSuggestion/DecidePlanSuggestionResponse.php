<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\DecidePlanSuggestion;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Improvement\PlanSuggestionDetails;

final readonly class DecidePlanSuggestionResponse implements UseCaseResponseInterface
{
    public function __construct(
        public PlanSuggestionDetails $readModel,
    ) {}
}
