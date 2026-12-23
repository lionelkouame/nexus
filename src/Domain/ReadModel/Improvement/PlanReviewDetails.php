<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * A document, an exercise or an exercise review to review again, by its name.
 */
final readonly class PlanReviewDetails
{
    /**
     * @param list<PlanReminderDetails> $reminders
     * @param list<PlanEventDetails>    $history
     */
    public function __construct(
        public string $id,
        public string $organisationId,
        public string $kind,
        public string $title,
        public ?string $lastReviewedOn,
        public ?string $nextReviewOn,
        public ?string $outcome,
        public ?string $followUp,
        public bool $overdue,
        public array $reminders,
        public array $history,
    ) {}
}
