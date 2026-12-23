<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\ActionProof;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanEvent;
use App\Domain\Entity\PlanReexamination;
use App\Domain\Entity\PlanReview;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Exception\Improvement\PlanActionNotFoundException;
use App\Domain\Exception\Improvement\PlanReviewNotFoundException;
use App\Domain\Exception\Improvement\PlanSuggestionNotFoundException;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanReviewId;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Organisation\OrganisationId;

/**
 * The improvement plans of the organisations: suggestions, actions, proofs and history (LOT 04, § 1).
 */
interface ImprovementPlanRepositoryInterface
{
    public function saveSuggestion(PlanSuggestion $suggestion): void;

    /**
     * @throws PlanSuggestionNotFoundException
     */
    public function getSuggestion(PlanSuggestionId $id): PlanSuggestion;

    /**
     * @return list<PlanSuggestion> from the oldest
     */
    public function suggestionsOf(OrganisationId $organisationId): array;

    public function saveAction(PlanAction $action): void;

    /**
     * @throws PlanActionNotFoundException
     */
    public function getAction(PlanActionId $id): PlanAction;

    /**
     * @return list<PlanAction> from the oldest
     */
    public function actionsOf(OrganisationId $organisationId): array;

    public function addProof(ActionProof $proof): void;

    /**
     * @return list<ActionProof> from the oldest
     */
    public function proofsOf(PlanActionId $actionId): array;

    public function saveReview(PlanReview $review): void;

    /**
     * @throws PlanReviewNotFoundException
     */
    public function getReview(PlanReviewId $id): PlanReview;

    /**
     * @return list<PlanReview> from the oldest
     */
    public function reviewsOf(OrganisationId $organisationId): array;

    public function addReexamination(PlanReexamination $reexamination): void;

    /**
     * @return list<PlanReexamination> from the oldest
     */
    public function reexaminationsOf(PlanSuggestionId $suggestionId): array;

    public function findActionOf(PlanSuggestionId $suggestionId): ?PlanAction;

    public function addEvent(PlanEvent $event): void;

    /**
     * @return list<PlanEvent> from the oldest
     */
    public function eventsOf(OrganisationId $organisationId): array;
}
