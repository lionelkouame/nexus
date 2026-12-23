<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

use App\Domain\Exception\InvalidValueException;
use App\Domain\ValueObject\Shared\Day;

/**
 * When reminders are due, in days (LOT 04, § 2). Only the step reached today counts: after a missed
 * run, the former ones are not sent again.
 */
final readonly class ReminderDelays
{
    /**
     * @param int $waitingFirst  days without a decision before the first reminder
     * @param int $waitingSecond days without a decision before the second one
     * @param int $dueEarly      days before a due date for the first reminder
     * @param int $dueNear       days before a due date for the second one
     *
     * @throws InvalidValueException
     */
    public function __construct(
        public int $waitingFirst,
        public int $waitingSecond,
        public int $dueEarly,
        public int $dueNear,
    ) {
        if ($waitingFirst < 1 || $waitingSecond <= $waitingFirst || $waitingSecond > 366 || $dueNear < 0 || $dueEarly <= $dueNear || $dueEarly > 366) {
            throw new InvalidValueException('Reminder delays are between 0 and 366 days, and the second one comes after the first.');
        }
    }

    public function waitingSince(Day $since, Day $today): ?ReminderStep
    {
        $days = $since->daysUntil($today);

        return match (true) {
            $days >= $this->waitingSecond => ReminderStep::WaitingSecond,
            $days >= $this->waitingFirst => ReminderStep::WaitingFirst,
            default => null,
        };
    }

    public function dueOn(Day $dueOn, Day $today): ?ReminderStep
    {
        $days = $today->daysUntil($dueOn);

        return match (true) {
            $days < 0 => ReminderStep::Overdue,
            $days <= $this->dueNear => ReminderStep::DueNear,
            $days <= $this->dueEarly => ReminderStep::DueEarly,
            default => null,
        };
    }
}
