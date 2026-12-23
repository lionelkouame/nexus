<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Shared\Day;

/**
 * A reminder that is due about one subject of a plan. The day it refers to and the round make it
 * unique: a new due date or a reopening may be reminded again, the same one never is.
 */
final readonly class DueReminder
{
    public function __construct(
        public string $subjectId,
        public ReminderStep $step,
        public Day $referenceOn,
        public int $round = 1,
    ) {}

    public function keyFor(AccountId $recipientId): string
    {
        return \sprintf('%s|%s|%s|%s|%d', $this->subjectId, $recipientId->value(), $this->step->value, $this->referenceOn->value(), $this->round);
    }
}
