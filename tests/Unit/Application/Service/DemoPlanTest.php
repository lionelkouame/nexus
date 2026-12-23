<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Demonstration\DemoPlan;
use App\Domain\Entity\DemoGame;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Demonstration\DemoGameId;
use App\Domain\ValueObject\Demonstration\DemoMoveKind;
use App\Domain\ValueObject\Improvement\ReminderDelays;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The game follows the story of the specification, on the real rules of a plan (LOT 04, § 8).
 */
final class DemoPlanTest extends TestCase
{
    public function testTheStoryGivesTheFiguresOfTheSpecification(): void
    {
        $game = self::game();
        self::assertSame(['B1' => 'verified', 'B2' => 'declared', 'B3' => 'open_on_time', 'B4' => 'open_late'], self::progress($game));
        $first = new DemoPlan($game)->measuresAt(0);
        self::assertSame([4, 50.0, 25.0], [$first->retained, $first->doneRate, $first->verifiedRate]);

        $game->play(DemoMoveKind::ValidateReference);
        self::assertTrue(new DemoPlan($game)->actions()[0]->toReexamine);
        self::assertSame(50.0, new DemoPlan($game)->measuresAt(0)->doneRate, 'A new version alone reopens nothing.');
        $game->advance(1);
        $game->play(DemoMoveKind::ReopenB1);
        $plan = new DemoPlan($game);
        $after = $plan->measuresAt(1);
        self::assertSame([4, 25.0, 0.0], [$after->retained, $after->doneRate, $after->verifiedRate]);
        $reopened = $plan->actions()[0];
        self::assertSame([1, false, false], [$reopened->proofs, $reopened->proofCurrent, $reopened->toReexamine], 'The proof is kept, and has to be renewed.');
        self::assertSame(50.0, $plan->measuresAt(0)->doneRate, 'The past does not change.');
    }

    public function testASuggestionCountsOnlyOnceAccepted(): void
    {
        $game = self::game();
        $game->play(DemoMoveKind::PostponeSuggestion);
        self::assertSame(['postponed', 4], [new DemoPlan($game)->suggestion(), new DemoPlan($game)->measuresAt(0)->retained]);
        $game->play(DemoMoveKind::AcceptSuggestion);
        self::assertSame(['accepted', 5], [new DemoPlan($game)->suggestion(), new DemoPlan($game)->measuresAt(0)->retained]);
    }

    /**
     * @param list<int>             $advances
     * @param list<DemoMoveKind>    $moves
     * @param array<string, string> $expected
     */
    #[DataProvider('days')]
    public function testTheRemindersOfTheDay(array $advances, array $moves, array $expected): void
    {
        $game = self::game();
        foreach ($moves as $move) {
            $game->play($move);
        }
        foreach ($advances as $days) {
            $game->advance($days);
        }
        self::assertSame($expected, array_column(new DemoPlan($game)->reminders(new ReminderDelays(7, 15, 30, 7)), 'step', 'code'));
    }

    /**
     * @return iterable<string, array{list<int>, list<DemoMoveKind>, array<string, string>}>
     */
    public static function days(): iterable
    {
        yield 'first day' => [[], [], ['B3' => 'due_near', 'B4' => 'overdue']];
        yield 'D+7' => [[7], [], ['B3' => 'due_near', 'B4' => 'overdue', 'B5' => 'waiting_first']];
        yield 'D+15' => [[7, 8], [], ['B3' => 'overdue', 'B4' => 'overdue', 'B5' => 'waiting_second']];
        yield 'nothing is asked once decided' => [[15], [DemoMoveKind::RefuseSuggestion, DemoMoveKind::DeclareB3, DemoMoveKind::DeclareB4], []];
        yield 'postponed' => [[], [DemoMoveKind::PostponeB4], ['B3' => 'due_near', 'B4' => 'due_early']];
    }

    public function testEveryDecisionCanBePlayed(): void
    {
        $game = self::game();
        foreach ([DemoMoveKind::ValidateReference, DemoMoveKind::ReopenB1, DemoMoveKind::RedeclareB1, DemoMoveKind::VerifyB2, DemoMoveKind::DeclareB3, DemoMoveKind::PostponeB4, DemoMoveKind::DeclareB4, DemoMoveKind::AcceptSuggestion, DemoMoveKind::AskHelp] as $move) {
            $game->play($move);
        }
        self::assertSame(['B1' => 'declared', 'B2' => 'verified', 'B3' => 'declared', 'B4' => 'declared', 'B5' => 'open_on_time'], self::progress($game));
        self::assertSame([], $game->allowedMoves());
    }

    /**
     * @return array<string, string>
     */
    private static function progress(DemoGame $game): array
    {
        return array_column(new DemoPlan($game)->actions(), 'progress', 'code');
    }

    private static function game(): DemoGame
    {
        return new DemoGame(DemoGameId::make('g'), StructureId::make('fr'), new Label('Jeu fictif'), new Day('2027-03-01'), AccountId::make('chloe'), new \DateTimeImmutable('2026-12-23'));
    }
}
