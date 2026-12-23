<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * A suggestion, with what it rests on and what was decided. Null means not known.
 */
final readonly class PlanSuggestionDetails
{
    /**
     * @param list<PlanEventDetails> $history
     * @param list<PlanReminderDetails> $reminders
     * @param list<PlanEvolutionDetails> $evolutions
     */
    public function __construct(
        public string $id,
        public string $organisationId,
        public string $origin,
        public string $title,
        public string $content,
        public string $nature,
        public string $finding,
        public ?string $reference,
        public ?string $publishedOn,
        public ?string $applicability,
        public ?string $limits,
        public ?string $justification,
        public string $status,
        public ?string $decisionReason,
        public ?string $reviewOn,
        public string $submittedByName,
        public \DateTimeImmutable $submittedAt,
        public array $history,
        public array $reminders,
        public array $evolutions,
    ) {}
}
