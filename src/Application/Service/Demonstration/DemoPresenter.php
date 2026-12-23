<?php

declare(strict_types=1);

namespace App\Application\Service\Demonstration;

use App\Domain\Entity\Account;
use App\Domain\Entity\DemoGame;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DemoGameRepositoryInterface;
use App\Domain\ReadModel\Demonstration\DemoBoard;
use App\Domain\ReadModel\Demonstration\DemoGameSummary;
use App\Domain\ReadModel\Demonstration\DemoGuestDetails;
use App\Domain\ValueObject\Demonstration\DemoMoveKind;
use App\Domain\ValueObject\Improvement\ReminderDelays;

/**
 * Presents a demonstration: its board to everyone who plays, its guests to those who manage it.
 */
final readonly class DemoPresenter
{
    public function __construct(
        private DemoAccess $access,
        private DemoGameRepositoryInterface $games,
        private AccountRepositoryInterface $accounts,
        private ClockInterface $clock,
    ) {}

    public function summary(Account $reader, DemoGame $game): DemoGameSummary
    {
        return new DemoGameSummary($game->id()->value(), $game->name()->value(), $game->referenceOn()->value(), $game->elapsedDays(), $this->access->manages($reader, $game));
    }

    /**
     * @throws AccountNotFoundException
     * @throws ActionNotAllowedException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    public function board(Account $reader, DemoGame $game): DemoBoard
    {
        $plan = new DemoPlan($game);
        $manages = $this->access->manages($reader, $game);

        return new DemoBoard(
            $game->id()->value(),
            $game->structureId()->value(),
            $game->name()->value(),
            $game->referenceOn()->value(),
            $game->elapsedDays(),
            $game->dayAt($game->elapsedDays())->value(),
            $plan->reference(),
            $plan->suggestion(),
            null !== $game->dayOf(DemoMoveKind::AskHelp),
            $plan->actions(),
            $plan->measuresAt($game->elapsedDays()),
            $plan->reminders(new ReminderDelays(7, 15, 30, 7)),
            $game->moves(),
            array_column($game->allowedMoves(), 'value'),
            $manages,
            $manages ? $this->guests($game) : [],
        );
    }

    /**
     * @return list<DemoGuestDetails>
     *
     * @throws AccountNotFoundException
     */
    private function guests(DemoGame $game): array
    {
        $now = $this->clock->now();
        $guests = [];
        foreach ($this->games->guestsOf($game->id()) as $guest) {
            $guests[] = new DemoGuestDetails(
                $guest->id()->value(),
                $this->accounts->get($guest->accountId())->displayName()->value(),
                $guest->startsOn()->value(),
                $guest->endsOn()->value(),
                match (true) {
                    null !== $guest->revokedAt() => 'revoked',
                    $guest->isInForceAt($now) => 'in_force',
                    $guest->isOpenAt($now) => 'to_come',
                    default => 'ended',
                },
            );
        }

        return $guests;
    }
}
