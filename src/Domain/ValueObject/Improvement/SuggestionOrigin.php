<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

use App\Domain\Entity\Organisation;

/**
 * Where a suggestion comes from: sent by the association, noted by the organisation, or drawn from
 * an improvement noted in the review of an exercise.
 */
enum SuggestionOrigin: string
{
    case Association = 'association';
    case Organisation = 'organisation';
    case ExerciseReview = 'exercise_review';
}
