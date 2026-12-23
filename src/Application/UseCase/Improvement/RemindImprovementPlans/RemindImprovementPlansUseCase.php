<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\RemindImprovementPlans;

use App\Application\Service\Improvement\PlanEvolutions;
use App\Application\Service\Improvement\PlanReminders;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Notification;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\PlanReminder;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\Port\Repository\PlanReminderRepositoryInterface;
use App\Domain\ReadModel\Preference\RunReport;
use App\Domain\ValueObject\Improvement\DueReminder;
use App\Domain\ValueObject\Improvement\PlanReminderId;
use App\Domain\ValueObject\Improvement\PlanSuggestionStatus;
use App\Domain\ValueObject\Improvement\ReminderDelays;
use App\Domain\ValueObject\Improvement\ReminderStep;
use App\Domain\ValueObject\Notification\NotificationId;
use App\Domain\ValueObject\Notification\NotificationType;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;

/**
 * Scheduled: reminds the people of an organisation of what waits for them in its plan, in one
 * notification each, which names the organisation and nothing of the content. A suggestion or a
 * review is for the representatives, an action for the person in charge, or for the representatives
 * when that person has no access any more. Nothing is ever decided here.
 *
 * @implements UseCaseInterface<RemindImprovementPlansRequest, RemindImprovementPlansResponse>
 */
final readonly class RemindImprovementPlansUseCase implements UseCaseInterface
{
    public function __construct(
        private OrganisationRepositoryInterface $organisations,
        private ImprovementPlanRepositoryInterface $plans,
        private PlanReminderRepositoryInterface $reminders,
        private NotificationRepositoryInterface $notifications,
        private AccountRepositoryInterface $accounts,
        private PlanReminders $settlement,
        private PlanEvolutions $evolutions,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RemindImprovementPlansRequest $request
     *
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): RemindImprovementPlansResponse
    {
        $delays = new ReminderDelays($request->waitingFirst, $request->waitingSecond, $request->dueEarly, $request->dueNear);
        $now = $this->clock->now();
        $sent = 0;
        foreach ($this->organisations->admitted() as $organisation) {
            $people = $this->people($organisation, $now);
            $sent += $this->transaction->run(fn (): int => $this->remind($organisation, $people, $delays, $now));
        }

        return new RemindImprovementPlansResponse(new RunReport($sent));
    }

    /**
     * @param array<string, OrganisationAccess> $people
     *
     * @throws InvalidValueException
     */
    private function remind(Organisation $organisation, array $people, ReminderDelays $delays, \DateTimeImmutable $now): int
    {
        $already = [];
        foreach ($this->reminders->ofOrganisation($organisation->id()) as $reminder) {
            $already[$reminder->key()] = true;
            if (!isset($people[$reminder->recipientId()->value()])) {
                $this->settlement->settle($reminder, $now);
            }
        }

        $sent = 0;
        foreach ($people as $access) {
            $due = array_filter(
                $this->dueFor($access, $organisation->id(), $people, $delays, Day::of($now)),
                static fn (DueReminder $reminder): bool => !isset($already[$reminder->keyFor($access->accountId())]),
            );
            if ([] === $due) {
                continue;
            }
            $notification = new Notification(NotificationId::make($this->idGenerator->generate()), $access->accountId(), NotificationType::PlanReminder, $organisation->name()->value(), $now);
            $this->notifications->save($notification);
            foreach ($due as $reminder) {
                $this->settlement->settleSubject($reminder->subjectId, $now, $access->accountId());
                $this->reminders->save(new PlanReminder(PlanReminderId::make($this->idGenerator->generate()), $organisation->id(), $access->accountId(), $reminder, $notification->id(), $now));
            }
            ++$sent;
        }

        return $sent;
    }

    /**
     * @param array<string, OrganisationAccess> $people
     *
     * @return list<DueReminder>
     */
    private function dueFor(OrganisationAccess $access, OrganisationId $organisationId, array $people, ReminderDelays $delays, Day $today): array
    {
        $due = [];
        foreach ($this->plans->actionsOf($organisationId) as $action) {
            $dueOn = $action->dueOn();
            $concerned = isset($people[$action->responsibleId()->value()]) ? $action->responsibleId()->equals($access->accountId()) : $access->isRepresentative();
            if (null === $dueOn || !$concerned || !$action->status()->isPending()) {
                continue;
            }
            $step = $delays->dueOn($dueOn, $today);
            if (null !== $step) {
                $due[] = new DueReminder($action->id()->value(), $step, $dueOn, $action->round());
            }
        }
        if (!$access->isRepresentative()) {
            return $due;
        }
        foreach ($this->plans->suggestionsOf($organisationId) as $suggestion) {
            $reference = $suggestion->reviewOn() ?? Day::of($suggestion->submittedAt());
            $step = match ($suggestion->status()) {
                PlanSuggestionStatus::Received, PlanSuggestionStatus::Consulted => $delays->waitingSince($reference, $today),
                PlanSuggestionStatus::Postponed => $reference->isAfter($today) ? null : ReminderStep::ReviewDay,
                default => null,
            };
            if (null !== $step) {
                $due[] = new DueReminder($suggestion->id()->value(), $step, $reference);
            }
            foreach ($this->evolutions->of($suggestion) as $evolution) {
                if (!$evolution->pending) {
                    continue;
                }
                $postponedTo = $evolution->decision?->reviewOn();
                $due[] = null === $postponedTo
                    ? new DueReminder($suggestion->id()->value(), $evolution->kind->isConfirmed() ? ReminderStep::EvolutionConfirmed : ReminderStep::EvolutionSignal, Day::of($evolution->change->reportedAt()), $evolution->change->number())
                    : new DueReminder($suggestion->id()->value(), ReminderStep::ReviewDay, $postponedTo, $evolution->change->number());
            }
        }
        foreach ($this->plans->reviewsOf($organisationId) as $review) {
            $nextReviewOn = $review->nextReviewOn();
            $step = null === $nextReviewOn ? null : $delays->dueOn($nextReviewOn, $today);
            if (null !== $nextReviewOn && null !== $step) {
                $due[] = new DueReminder($review->id()->value(), $step, $nextReviewOn);
            }
        }

        return $due;
    }

    /**
     * The people who may enter the space now, by account.
     *
     * @return array<string, OrganisationAccess>
     *
     * @throws AccountNotFoundException
     */
    private function people(Organisation $organisation, \DateTimeImmutable $now): array
    {
        $people = [];
        foreach ($this->organisations->accessesOf($organisation->id()) as $access) {
            $id = $access->accountId()->value();
            if ($access->isInForceAt($now) && $this->accounts->get($access->accountId())->isActive() && true !== ($people[$id] ?? null)?->isRepresentative()) {
                $people[$id] = $access;
            }
        }

        return $people;
    }
}
