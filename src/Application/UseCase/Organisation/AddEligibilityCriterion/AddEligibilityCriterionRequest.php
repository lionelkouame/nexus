<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\AddEligibilityCriterion;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class AddEligibilityCriterionRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $structureId,
        public string $label,
    ) {}
}
