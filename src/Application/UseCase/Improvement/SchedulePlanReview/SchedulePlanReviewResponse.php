<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\SchedulePlanReview;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Improvement\PlanReviewDetails;

final readonly class SchedulePlanReviewResponse implements UseCaseResponseInterface
{
    public function __construct(
        public PlanReviewDetails $readModel,
    ) {}
}
