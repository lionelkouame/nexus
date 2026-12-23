<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\ImprovementPlan;

final readonly class ImprovementPlanOutput
{
    /**
     * @param list<PlanSuggestionOutput> $suggestions
     * @param list<PlanActionOutput> $actions
     * @param list<PlanReferenceOutput> $references
     * @param list<PlanPersonOutput> $people
     * @param list<PlanReviewOutput> $reviews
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

    public static function fromReadModel(ImprovementPlan $plan): self
    {
        return new self(
            $plan->organisationId,
            $plan->organisationName,
            $plan->manages,
            array_map(PlanSuggestionOutput::fromReadModel(...), $plan->suggestions),
            array_map(PlanActionOutput::fromReadModel(...), $plan->actions),
            array_map(PlanReferenceOutput::fromReadModel(...), $plan->references),
            array_map(PlanPersonOutput::fromReadModel(...), $plan->people),
            array_map(PlanReviewOutput::fromReadModel(...), $plan->reviews),
        );
    }
}
