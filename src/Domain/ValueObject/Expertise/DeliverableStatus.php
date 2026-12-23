<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Expertise;

/**
 * A deliverable is reviewed by someone else than its author before the organisation can read it.
 */
enum DeliverableStatus: string
{
    case ToReview = 'to_review';
    case ChangesRequested = 'changes_requested';
    case Validated = 'validated';
}
