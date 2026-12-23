<?php

declare(strict_types=1);

namespace App\Application\Service\Demonstration;

use App\Application\Service\Improvement\ActionHistory;
use App\Domain\Entity\DemoGame;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanEvent;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\ReadModel\Demonstration\DemoAction;
use App\Domain\ReadModel\Demonstration\DemoReminder;
use App\Domain\ReadModel\Improvement\PlanMeasures;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Demonstration\DemoMoveKind;
use App\Domain\ValueObject\Improvement\ActionCompletion;
use App\Domain\ValueObject\Improvement\ActionProgress;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanEventId;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Improvement\ReminderDelays;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;

/**
 * Replays a game on the real rules of an improvement plan, in memory only: four actions accepted by
 * a fictitious organisation, and what the players decided since. Nothing here is saved, sent nor
 * counted anywhere.
 */
final class DemoPlan
{
    private const array DUE = ['B1' => 30, 'B2' => 20, 'B3' => 7, 'B4' => -1];

    /** @var array<string, PlanAction> */
    private array $actions = [];

    /** @var list<PlanEvent> */
    private array $events = [];

    /** @var array<string, int> */
    private array $proofs = ['B1' => 1, 'B2' => 1];

    /**
     * @throws InvalidPlanException
     * @throws ActionNotAllowedException
     * @throws InvalidValueException
     */
    public function __construct(
        private readonly DemoGame $game,
    ) {
        foreach (self::DUE as $code => $due) {
            $this->accept($code, -30, $due);
        }
        $this->carryOut('B1', -10);
        $this->verify('B1', -9);
        $this->carryOut('B2', -3);
        $this->start('B3', -5);
        $this->start('B4', -20);
        foreach ($game->moves() as $move) {
            $this->replay(DemoMoveKind::from($move['move']), $move['day']);
        }
    }

    /**
     * @return list<DemoAction>
     */
    public function actions(): array
    {
        $today = $this->game->dayAt($this->game->elapsedDays());
        $history = new ActionHistory($this->events);
        $actions = [];
        foreach ($this->actions as $code => $action) {
            $actions[] = new DemoAction(
                $code,
                ($history->progressOn($action, $today) ?? ActionProgress::OpenOnTime)->value,
                $action->dueOn()?->value() ?? '',
                $this->proofs[$code] ?? 0,
                ActionCompletion::None !== $action->completion(),
                'B1' === $code && null !== $this->game->dayOf(DemoMoveKind::ValidateReference) && null === $this->reexaminedOn(),
            );
        }

        return $actions;
    }

    /**
     * @param int $day counted from the reference date
     */
    public function measuresAt(int $day): PlanMeasures
    {
        return new ActionHistory($this->events)->measuresOn(array_values($this->actions), $this->game->dayAt($day));
    }

    /**
     * What a real plan would remind of on that day, with the usual delays.
     *
     * @return list<DemoReminder>
     */
    public function reminders(ReminderDelays $delays): array
    {
        $today = $this->game->dayAt($this->game->elapsedDays());
        $reminders = [];
        foreach ($this->actions as $code => $action) {
            $step = null !== $action->dueOn() && $action->status()->isPending() ? $delays->dueOn($action->dueOn(), $today) : null;
            if (null !== $step) {
                $reminders[] = new DemoReminder($code, $step->value);
            }
        }
        $waiting = 'undecided' === $this->suggestion() ? $delays->waitingSince($this->game->referenceOn(), $today) : null;
        if (null !== $waiting) {
            $reminders[] = new DemoReminder('B5', $waiting->value);
        }

        return $reminders;
    }

    public function suggestion(): string
    {
        return match (true) {
            null !== $this->game->dayOf(DemoMoveKind::AcceptSuggestion) => 'accepted',
            null !== $this->game->dayOf(DemoMoveKind::RefuseSuggestion) => 'refused',
            null !== $this->game->dayOf(DemoMoveKind::PostponeSuggestion) => 'postponed',
            default => 'undecided',
        };
    }

    public function reference(): string
    {
        return match (true) {
            null !== $this->reexaminedOn() => 'reexamined',
            null !== $this->game->dayOf(DemoMoveKind::ValidateReference) => 'validated',
            default => 'unverified_signal',
        };
    }

    private function reexaminedOn(): ?int
    {
        return $this->game->dayOf(DemoMoveKind::ReopenB1) ?? $this->game->dayOf(DemoMoveKind::KeepB1);
    }

    /**
     * @throws InvalidPlanException
     * @throws ActionNotAllowedException
     * @throws InvalidValueException
     */
    private function replay(DemoMoveKind $move, int $day): void
    {
        switch ($move) {
            case DemoMoveKind::ReopenB1:
                $this->actions['B1']->reopen();
                $this->record('B1', PlanEventKind::ActionReopened, $day);
                break;
            case DemoMoveKind::RedeclareB1:
                $this->carryOut('B1', $day);
                $this->proofs['B1'] = 2;
                break;
            case DemoMoveKind::VerifyB2:
                $this->verify('B2', $day);
                break;
            case DemoMoveKind::DeclareB3:
                $this->carryOut('B3', $day);
                $this->proofs['B3'] = 1;
                break;
            case DemoMoveKind::PostponeB4:
                $dueOn = $this->game->dayAt($day + 15);
                $this->actions['B4']->reschedule($dueOn, $this->moment($day));
                $this->record('B4', PlanEventKind::ActionRescheduled, $day, $dueOn);
                break;
            case DemoMoveKind::DeclareB4:
                $this->carryOut('B4', $day);
                $this->proofs['B4'] = 1;
                break;
            case DemoMoveKind::AcceptSuggestion:
                $this->accept('B5', $day, $day + 30);
                break;
            case DemoMoveKind::ValidateReference:
            case DemoMoveKind::KeepB1:
            case DemoMoveKind::PostponeSuggestion:
            case DemoMoveKind::RefuseSuggestion:
            case DemoMoveKind::AskHelp:
                break;
        }
    }

    /**
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    private function accept(string $code, int $day, int $due): void
    {
        $this->actions[$code] = new PlanAction(PlanActionId::make($code), OrganisationId::make('B'), PlanSuggestionId::make($code), new Label($code), AccountId::make('in-charge'), $this->game->dayAt($due), new Label($code), null, AccountId::make('representative'), $this->moment($day));
    }

    /**
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    private function start(string $code, int $day): void
    {
        $this->actions[$code]->start();
        $this->record($code, PlanEventKind::ActionStarted, $day);
    }

    /**
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    private function carryOut(string $code, int $day): void
    {
        $this->actions[$code]->declareDone(AccountId::make('in-charge'));
        $this->record($code, PlanEventKind::ActionDeclared, $day);
    }

    /**
     * @throws InvalidPlanException
     * @throws ActionNotAllowedException
     * @throws InvalidValueException
     */
    private function verify(string $code, int $day): void
    {
        $this->actions[$code]->verify(AccountId::make('representative'), true);
        $this->record($code, PlanEventKind::ActionVerified, $day);
    }

    /**
     * @throws InvalidValueException
     */
    private function record(string $code, PlanEventKind $kind, int $day, ?Day $dueOn = null): void
    {
        $this->events[] = new PlanEvent(PlanEventId::make('game'), OrganisationId::make('B'), $code, $kind, null, AccountId::make('representative'), $this->moment($day), $dueOn);
    }

    private function moment(int $day): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->game->dayAt($day)->value().' 12:00');
    }
}
