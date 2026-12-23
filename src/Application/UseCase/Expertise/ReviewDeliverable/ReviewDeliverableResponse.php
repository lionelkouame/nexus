<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\ReviewDeliverable;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Expertise\ExpertiseDetails;

final readonly class ReviewDeliverableResponse implements UseCaseResponseInterface
{
    public function __construct(
        public ExpertiseDetails $readModel,
    ) {}
}
