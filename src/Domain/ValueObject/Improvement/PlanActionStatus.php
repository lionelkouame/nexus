<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * Where an accepted action stands. "Late" is not a status: it is deduced from the due date.
 */
enum PlanActionStatus: string
{
    case ToDo = 'to_do';
    case InProgress = 'in_progress';
    case DeclaredDone = 'declared_done';
    case Verified = 'verified';
    case Closed = 'closed';
    case Reopened = 'reopened';

    /**
     * Still to be carried out.
     */
    public function isPending(): bool
    {
        return \in_array($this, [self::ToDo, self::InProgress, self::Reopened], true);
    }
}
