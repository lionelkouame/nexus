<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\ListStructureExpertise;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Expertise\ExpertiseSummary;

final readonly class ListStructureExpertiseResponse implements UseCaseResponseInterface
{
    /**
     * @param list<ExpertiseSummary> $readModel
     */
    public function __construct(
        public array $readModel,
    ) {}
}
