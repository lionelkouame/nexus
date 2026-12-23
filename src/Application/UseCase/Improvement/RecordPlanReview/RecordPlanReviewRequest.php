<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\RecordPlanReview;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class RecordPlanReviewRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $reviewId,
        public string $outcome,
        public ?string $followUp = null,
        public ?string $nextReviewOn = null,
    ) {}
}
