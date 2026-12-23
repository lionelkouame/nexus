<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Expertise;

use App\Domain\ReadModel\Brain\Recommendation;

/**
 * What an organisation asks for.
 */
enum DeliverableKind: string
{
    case Guide = 'guide';
    case Template = 'template';
    case Recommendation = 'recommendation';
    case FictitiousExercise = 'fictitious_exercise';
}
