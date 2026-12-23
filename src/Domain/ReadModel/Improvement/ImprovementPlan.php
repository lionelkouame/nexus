<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * The single list of the suggestions, decisions and actions of an organisation. Someone who does not
 * represent it sees only the actions they are in charge of.
 */
final readonly class ImprovementPlan
{
    /**
     * @param list<PlanSuggestionDetails> $suggestions
     * @param list<PlanActionDetails>     $actions
     * @param list<PlanReference>         $references  offered to the representatives
     * @param list<PlanPerson>            $people      offered to the representatives
     * @param list<PlanReviewDetails>     $reviews     shown to the representatives
     */
    public function __construct(
        public string $organisationId,
        public string $organisationName,
        public bool $manages,
        public array $suggestions,
        public array $actions,
        public array $references,
        public array $people,
        public array $reviews,
    ) {}
}
