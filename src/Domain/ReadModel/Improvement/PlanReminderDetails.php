<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * A reminder sent about a subject of the plan. "settled" says that it has no object any more.
 */
final readonly class PlanReminderDetails
{
    public function __construct(
        public string $step,
        public string $recipientName,
        public \DateTimeImmutable $sentAt,
        public bool $settled,
    ) {}
}
