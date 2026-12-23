<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * Where an action stands on a given day, for a report. Each action is in one of them only. An
 * abandoned one was closed before being carried out: it is counted apart.
 */
enum ActionProgress: string
{
    case Verified = 'verified';
    case Declared = 'declared';
    case OpenOnTime = 'open_on_time';
    case OpenLate = 'open_late';
    case OpenWithoutDueDate = 'open_without_due_date';
    case Abandoned = 'abandoned';

    public function isDone(): bool
    {
        return self::Verified === $this || self::Declared === $this;
    }
}
