<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\SchedulePlanReview;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class SchedulePlanReviewRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
        public string $kind,
        public string $title,
        public string $nextReviewOn,
        public ?string $lastReviewedOn = null,
    ) {}
}
