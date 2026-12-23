<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * Which reminder is due: a suggestion waits for a decision (twice), the day set to examine a postponed
 * one has come, or a due date is near (twice) or past.
 */
enum ReminderStep: string
{
    case WaitingFirst = 'waiting_first';
    case WaitingSecond = 'waiting_second';
    case ReviewDay = 'review_day';
    case DueEarly = 'due_early';
    case DueNear = 'due_near';
    case Overdue = 'overdue';
}
