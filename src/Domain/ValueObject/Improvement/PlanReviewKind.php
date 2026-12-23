<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

use App\Domain\Entity\Document;
use App\Domain\Entity\Exercise;

/**
 * What an organisation reviews from time to time.
 */
enum PlanReviewKind: string
{
    case Document = 'document';
    case Exercise = 'exercise';
    case ExerciseReview = 'exercise_review';
}
