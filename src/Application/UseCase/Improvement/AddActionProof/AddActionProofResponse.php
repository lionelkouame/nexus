<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\AddActionProof;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Improvement\PlanActionDetails;

final readonly class AddActionProofResponse implements UseCaseResponseInterface
{
    public function __construct(
        public PlanActionDetails $readModel,
    ) {}
}
