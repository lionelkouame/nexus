<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * An action of the plan. "completion" is what is established (none, declared or verified), kept once
 * closed; "late" is deduced from the due date; "toReexamine" says that the reference behind it evolved.
 */
final readonly class PlanActionDetails
{
    /**
     * @param list<ActionProofDetails> $proofs
     * @param list<PlanEventDetails>   $history
     * @param list<PlanReminderDetails> $reminders
     */
    public function __construct(
        public string $id,
        public string $organisationId,
        public string $suggestionId,
        public string $title,
        public string $responsibleName,
        public bool $responsibleHasAccess,
        public ?string $dueOn,
        public ?string $initialDueOn,
        public string $expectedProof,
        public ?string $relatedItem,
        public string $status,
        public string $completion,
        public bool $late,
        public array $proofs,
        public array $history,
        public array $reminders,
        public bool $toReexamine,
    ) {}
}
