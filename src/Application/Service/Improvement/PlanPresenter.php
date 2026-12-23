<?php

declare(strict_types=1);

namespace App\Application\Service\Improvement;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Domain\Entity\Account;
use App\Domain\Entity\ActionProof;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanReminder;
use App\Domain\Entity\PlanReview;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Improvement\PlanSuggestionNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\Port\Repository\PlanReminderRepositoryInterface;
use App\Domain\ReadModel\Improvement\ActionProofDetails;
use App\Domain\ReadModel\Improvement\ImprovementPlan;
use App\Domain\ReadModel\Improvement\PlanActionDetails;
use App\Domain\ReadModel\Improvement\PlanEventDetails;
use App\Domain\ReadModel\Improvement\PlanEvolutionDetails;
use App\Domain\ReadModel\Improvement\PlanPerson;
use App\Domain\ReadModel\Improvement\PlanReminderDetails;
use App\Domain\ReadModel\Improvement\PlanReviewDetails;
use App\Domain\ReadModel\Improvement\PlanSuggestionDetails;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\OrganisationId;

/**
 * Presents an improvement plan, or one of its suggestions or actions, to someone who may read it.
 */
final readonly class PlanPresenter
{
    public function __construct(
        private OrganisationAccessControl $access,
        private OrganisationRepositoryInterface $organisations,
        private ImprovementPlanRepositoryInterface $plans,
        private PlanReferences $references,
        private PlanEvolutions $evolutions,
        private PlanReminderRepositoryInterface $reminders,
        private AccountRepositoryInterface $accounts,
        private ClockInterface $clock,
    ) {}

    /**
     * @throws AccountNotFoundException
     */
    public function plan(Account $reader, Organisation $organisation): ImprovementPlan
    {
        $manages = $this->access->represents($reader, $organisation);
        $actions = [];
        foreach ($this->plans->actionsOf($organisation->id()) as $action) {
            if ($manages || $action->responsibleId()->equals($reader->id())) {
                $actions[] = $this->action($action);
            }
        }
        $people = [];
        if ($manages) {
            foreach ($this->organisations->accessesOf($organisation->id()) as $access) {
                if ($access->isInForceAt($this->clock->now())) {
                    $people[] = new PlanPerson($access->id()->value(), $this->name($access->accountId()));
                }
            }
        }

        return new ImprovementPlan(
            $organisation->id()->value(),
            $organisation->name()->value(),
            $manages,
            $manages ? array_map($this->suggestion(...), $this->plans->suggestionsOf($organisation->id())) : [],
            $actions,
            $manages ? $this->references->of($organisation) : [],
            $people,
            $manages ? array_map($this->review(...), $this->plans->reviewsOf($organisation->id())) : [],
        );
    }

    /**
     * @throws AccountNotFoundException
     */
    public function suggestion(PlanSuggestion $suggestion): PlanSuggestionDetails
    {
        return new PlanSuggestionDetails(
            $suggestion->id()->value(),
            $suggestion->organisationId()->value(),
            $suggestion->origin()->value,
            $suggestion->title()->value(),
            $suggestion->content()->value(),
            $suggestion->nature()->value,
            $suggestion->finding()->value,
            $suggestion->reference()?->value(),
            $suggestion->publishedOn()?->value(),
            $suggestion->applicability()?->value(),
            $suggestion->limits()?->value(),
            $suggestion->justification()?->value(),
            $suggestion->status()->value,
            $suggestion->decisionReason()?->value(),
            $suggestion->reviewOn()?->value(),
            $this->name($suggestion->submittedBy()),
            $suggestion->submittedAt(),
            $this->history($suggestion->organisationId(), $suggestion->id()->value()),
            $this->remindersOf($suggestion->id()->value()),
            array_map(self::evolution(...), $this->evolutions->of($suggestion)),
        );
    }

    /**
     * @throws AccountNotFoundException
     */
    public function action(PlanAction $action): PlanActionDetails
    {
        $now = $this->clock->now();
        $proofs = array_map(fn (ActionProof $proof): ActionProofDetails => new ActionProofDetails($proof->reference()->value(), $this->name($proof->addedBy()), $proof->addedAt(), $proof->round() === $action->round()), $this->plans->proofsOf($action->id()));

        return new PlanActionDetails(
            $action->id()->value(),
            $action->organisationId()->value(),
            $action->suggestionId()->value(),
            $action->title()->value(),
            $this->name($action->responsibleId()),
            array_any($this->organisations->accessesOfAccount($action->responsibleId(), $action->organisationId()), static fn (OrganisationAccess $access): bool => $access->isInForceAt($now)),
            $action->dueOn()?->value(),
            $action->initialDueOn()?->value(),
            $action->expectedProof()->value(),
            $action->relatedItem()?->value(),
            $action->status()->value,
            $action->completion()->value,
            $action->isLateAt($now),
            $proofs,
            $this->history($action->organisationId(), $action->id()->value()),
            $this->remindersOf($action->id()->value()),
            $this->isToReexamine($action),
        );
    }

    /**
     * @throws AccountNotFoundException
     */
    public function review(PlanReview $review): PlanReviewDetails
    {
        return new PlanReviewDetails(
            $review->id()->value(),
            $review->organisationId()->value(),
            $review->kind()->value,
            $review->title()->value(),
            $review->lastReviewedOn()?->value(),
            $review->nextReviewOn()?->value(),
            $review->outcome()?->value(),
            $review->followUp()?->value(),
            $review->isOverdueAt($this->clock->now()),
            $this->remindersOf($review->id()->value()),
            $this->history($review->organisationId(), $review->id()->value()),
        );
    }

    private static function evolution(PlanEvolution $evolution): PlanEvolutionDetails
    {
        $change = $evolution->change;
        $known = $evolution->kind->isConfirmed();
        $dates = $change->dates();

        return new PlanEvolutionDetails(
            $change->id()->value(),
            $evolution->kind->value,
            $evolution->pending,
            $evolution->source->name()->value(),
            $evolution->source->publisher()->value(),
            $evolution->source->territory()->value(),
            $evolution->source->lastCheckFailed(),
            $change->nature()->value,
            $change->reference()->value(),
            $known ? $change->summary()->value() : null,
            $known ? $change->limits()?->value() : null,
            $known ? $dates->publishedOn?->value() : null,
            $known ? $dates->inForceOn?->value() : null,
            $known ? $dates->appliesOn?->value() : null,
            $known ? $dates->transposedBy?->value() : null,
            $evolution->decision?->outcome()->value,
            $evolution->decision?->reason()->value(),
            $evolution->decision?->reviewOn()?->value(),
        );
    }

    private function isToReexamine(PlanAction $action): bool
    {
        try {
            $suggestion = $this->plans->getSuggestion($action->suggestionId());
        } catch (PlanSuggestionNotFoundException) {
            return false;
        }

        return array_any($this->evolutions->of($suggestion), static fn (PlanEvolution $evolution): bool => $evolution->pending);
    }

    /**
     * @return list<PlanReminderDetails>
     *
     * @throws AccountNotFoundException
     */
    private function remindersOf(string $subjectId): array
    {
        return array_map(fn (PlanReminder $reminder): PlanReminderDetails => new PlanReminderDetails($reminder->step()->value, $this->name($reminder->recipientId()), $reminder->sentAt(), null !== $reminder->settledAt()), $this->reminders->ofSubject($subjectId));
    }

    /**
     * @return list<PlanEventDetails>
     *
     * @throws AccountNotFoundException
     */
    private function history(OrganisationId $organisationId, string $subjectId): array
    {
        $history = [];
        foreach ($this->plans->eventsOf($organisationId) as $event) {
            if ($event->subjectId() === $subjectId) {
                $history[] = new PlanEventDetails($event->kind()->value, $event->note()?->value(), $this->name($event->actorId()), $event->occurredAt());
            }
        }

        return $history;
    }

    /**
     * @throws AccountNotFoundException
     */
    private function name(AccountId $id): string
    {
        return $this->accounts->get($id)->displayName()->value();
    }
}
