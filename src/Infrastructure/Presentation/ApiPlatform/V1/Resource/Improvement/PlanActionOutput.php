<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanActionDetails;

final readonly class PlanActionOutput
{
    /**
     * @param list<ActionProofOutput> $proofs
     * @param list<PlanEventOutput> $history
     * @param list<PlanReminderOutput> $reminders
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

    public static function fromReadModel(PlanActionDetails $action): self
    {
        return new self(
            $action->id,
            $action->organisationId,
            $action->suggestionId,
            $action->title,
            $action->responsibleName,
            $action->responsibleHasAccess,
            $action->dueOn,
            $action->initialDueOn,
            $action->expectedProof,
            $action->relatedItem,
            $action->status,
            $action->completion,
            $action->late,
            array_map(ActionProofOutput::fromReadModel(...), $action->proofs),
            array_map(PlanEventOutput::fromReadModel(...), $action->history),
            array_map(PlanReminderOutput::fromReadModel(...), $action->reminders),
            $action->toReexamine,
        );
    }
}
