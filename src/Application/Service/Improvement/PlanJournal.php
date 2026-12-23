<?php

declare(strict_types=1);

namespace App\Application\Service\Improvement;

use App\Domain\Entity\ActionProof;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanEvent;
use App\Domain\Entity\PlanReexamination;
use App\Domain\Entity\PlanReview;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\PlanEventId;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Text;

/**
 * Saves what a decision touched in a plan and its history, and stops the reminders it leaves without
 * object, all together or not at all.
 */
final readonly class PlanJournal
{
    public function __construct(
        private ImprovementPlanRepositoryInterface $plans,
        private PlanReminders $reminders,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
    ) {}

    /**
     * @param PlanAction|null $opened the action opened by an acceptance
     */
    public function suggestion(PlanSuggestion $suggestion, PlanEventKind $kind, ?Text $note, AccountId $actorId, \DateTimeImmutable $now, ?PlanAction $opened = null): void
    {
        $this->transaction->run(function () use ($suggestion, $kind, $note, $actorId, $now, $opened): void {
            $this->plans->saveSuggestion($suggestion);
            if (null !== $opened) {
                $this->plans->saveAction($opened);
            }
            $this->event($suggestion->organisationId(), $suggestion->id()->value(), $kind, $note, $actorId, $now);
        });
    }

    public function action(PlanAction $action, PlanEventKind $kind, ?Text $note, AccountId $actorId, \DateTimeImmutable $now, ?ActionProof $proof = null): void
    {
        $this->transaction->run(function () use ($action, $kind, $note, $actorId, $now, $proof): void {
            $this->plans->saveAction($action);
            if (null !== $proof) {
                $this->plans->addProof($proof);
            }
            $this->event($action->organisationId(), $action->id()->value(), $kind, $note, $actorId, $now, PlanEventKind::ActionRescheduled === $kind ? $action->dueOn() : null);
        });
    }

    /**
     * A decision after a reference evolved, with what it changes: the action, the former suggestion
     * and the new one that takes its place.
     *
     * @param list<array{PlanAction|PlanSuggestion, PlanEventKind}> $changed
     */
    public function reexamination(PlanReexamination $reexamination, array $changed): void
    {
        $this->transaction->run(function () use ($reexamination, $changed): void {
            $this->plans->addReexamination($reexamination);
            $this->event($reexamination->organisationId(), $reexamination->suggestionId()->value(), PlanEventKind::SuggestionReexamined, $reexamination->reason(), $reexamination->decidedBy(), $reexamination->decidedAt());
            foreach ($changed as [$subject, $kind]) {
                $subject instanceof PlanAction ? $this->plans->saveAction($subject) : $this->plans->saveSuggestion($subject);
                $this->event($subject->organisationId(), $subject->id()->value(), $kind, $reexamination->reason(), $reexamination->decidedBy(), $reexamination->decidedAt());
            }
        });
    }

    public function review(PlanReview $review, PlanEventKind $kind, ?Text $note, AccountId $actorId, \DateTimeImmutable $now): void
    {
        $this->transaction->run(function () use ($review, $kind, $note, $actorId, $now): void {
            $this->plans->saveReview($review);
            $this->event($review->organisationId(), $review->id()->value(), $kind, $note, $actorId, $now);
        });
    }

    /**
     * @throws InvalidValueException
     */
    private function event(OrganisationId $organisationId, string $subjectId, PlanEventKind $kind, ?Text $note, AccountId $actorId, \DateTimeImmutable $now, ?Day $dueOn = null): void
    {
        $this->plans->addEvent(new PlanEvent(PlanEventId::make($this->idGenerator->generate()), $organisationId, $subjectId, $kind, $note, $actorId, $now, $dueOn));
        if ($kind->endsReminders()) {
            $this->reminders->settleSubject($subjectId, $now);
        }
    }
}
