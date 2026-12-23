<?php

declare(strict_types=1);

namespace App\Application\Service\Improvement;

use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanEvent;
use App\Domain\ReadModel\Improvement\PlanMeasures;
use App\Domain\ValueObject\Improvement\ActionCompletion;
use App\Domain\ValueObject\Improvement\ActionProgress;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Shared\Day;

/**
 * Works out where an action stood at the end of a day, from its history alone: the same method for
 * today and for a former day, so that two reports can be compared (LOT 04, § 6).
 */
final readonly class ActionHistory
{
    /**
     * @param list<PlanEvent> $events those of the plan, from the oldest
     */
    public function __construct(
        private array $events,
    ) {}

    /**
     * @return ActionProgress|null null when it was not accepted yet
     */
    public function progressOn(PlanAction $action, Day $day): ?ActionProgress
    {
        if (Day::of($action->acceptedAt())->isAfter($day)) {
            return null;
        }
        $completion = ActionCompletion::None;
        $closed = false;
        foreach ($this->until($action, $day) as $event) {
            $completion = match ($event->kind()) {
                PlanEventKind::ActionDeclared => ActionCompletion::Declared,
                PlanEventKind::ActionVerified => ActionCompletion::Verified,
                PlanEventKind::ActionReopened => ActionCompletion::None,
                default => $completion,
            };
            $closed = match ($event->kind()) {
                PlanEventKind::ActionClosed => true,
                PlanEventKind::ActionReopened => false,
                default => $closed,
            };
        }
        $dueOn = $this->dueDateOn($action, $day);

        return match (true) {
            ActionCompletion::Verified === $completion => ActionProgress::Verified,
            ActionCompletion::Declared === $completion => ActionProgress::Declared,
            $closed => ActionProgress::Abandoned,
            null === $dueOn => ActionProgress::OpenWithoutDueDate,
            $dueOn->isBefore($day) => ActionProgress::OpenLate,
            default => ActionProgress::OpenOnTime,
        };
    }

    /**
     * The due date in force at the end of that day, postponements included. One recorded before the
     * history kept its date counts with the current due date.
     */
    public function dueDateOn(PlanAction $action, Day $day): ?Day
    {
        $dueOn = $action->initialDueOn();
        foreach ($this->until($action, $day) as $event) {
            $dueOn = PlanEventKind::ActionRescheduled === $event->kind() ? $event->dueOn() ?? $action->dueOn() : $dueOn;
        }

        return $dueOn;
    }

    public function wasPostponedOn(PlanAction $action, Day $day): bool
    {
        return array_any($this->until($action, $day), static fn (PlanEvent $event): bool => PlanEventKind::ActionRescheduled === $event->kind());
    }

    /**
     * What these actions show at the end of a day, each counted once.
     *
     * @param list<PlanAction> $actions
     */
    public function measuresOn(array $actions, Day $day): PlanMeasures
    {
        $counts = array_fill_keys(array_column(ActionProgress::cases(), 'value'), 0);
        $postponed = 0;
        foreach ($actions as $action) {
            $progress = $this->progressOn($action, $day);
            if (null === $progress) {
                continue;
            }
            ++$counts[$progress->value];
            if (!$progress->isDone() && ActionProgress::Abandoned !== $progress && $this->wasPostponedOn($action, $day)) {
                ++$postponed;
            }
        }

        return new PlanMeasures($day->value(), $counts['verified'], $counts['declared'], $counts['open_on_time'], $counts['open_late'], $counts['open_without_due_date'], $counts['abandoned'], $postponed);
    }

    /**
     * @return list<PlanEvent>
     */
    private function until(PlanAction $action, Day $day): array
    {
        return array_values(array_filter($this->events, static fn (PlanEvent $event): bool => $event->subjectId() === $action->id()->value() && !Day::of($event->occurredAt())->isAfter($day)));
    }
}
