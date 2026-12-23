<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\DemoGame;
use App\Domain\Entity\DemoGuest;
use App\Domain\Exception\Demonstration\InvalidDemoException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Demonstration\DemoGameId;
use App\Domain\ValueObject\Demonstration\DemoGuestId;
use App\Domain\ValueObject\Demonstration\DemoMoveKind;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DemoGameTest extends TestCase
{
    #[DataProvider('refusedMoves')]
    public function testADecisionOutOfPlaceIsRefused(DemoMoveKind ...$moves): void
    {
        $game = self::game();
        $last = array_pop($moves);
        self::assertNotNull($last);
        foreach ($moves as $move) {
            $game->play($move);
        }
        $this->expectException(InvalidDemoException::class);
        $game->play($last);
    }

    /**
     * @return iterable<string, list<DemoMoveKind>>
     */
    public static function refusedMoves(): iterable
    {
        yield 'an unverified signal reopens nothing' => [DemoMoveKind::ReopenB1];
        yield 'twice' => [DemoMoveKind::VerifyB2, DemoMoveKind::VerifyB2];
        yield 'reopened after it was kept' => [DemoMoveKind::ValidateReference, DemoMoveKind::KeepB1, DemoMoveKind::ReopenB1];
        yield 'postponed once done' => [DemoMoveKind::DeclareB4, DemoMoveKind::PostponeB4];
        yield 'accepted after a refusal' => [DemoMoveKind::RefuseSuggestion, DemoMoveKind::AcceptSuggestion];
    }

    public function testResettingErasesTheGameOnly(): void
    {
        $game = self::game();
        $game->advance(7);
        $game->play(DemoMoveKind::AskHelp);
        self::assertSame(7, $game->dayOf(DemoMoveKind::AskHelp));
        $game->reset();
        self::assertSame([0, [], '2027-03-01'], [$game->elapsedDays(), $game->moves(), $game->referenceOn()->value()]);
    }

    #[DataProvider('refusedDays')]
    public function testTimeOnlyMovesForwardAndWithinReason(int ...$days): void
    {
        $game = self::game();
        $last = array_pop($days);
        self::assertNotNull($last);
        foreach ($days as $some) {
            $game->advance($some);
        }
        $this->expectException(InvalidDemoException::class);
        $game->advance($last);
    }

    /**
     * @return iterable<string, list<int>>
     */
    public static function refusedDays(): iterable
    {
        yield 'back' => [-1];
        yield 'too far at once' => [61];
        yield 'over a year' => [60, 60, 60, 60, 60, 60, 6];
    }

    public function testAGuestPlaysBetweenTwoDaysUntilRevoked(): void
    {
        $guest = self::guest('2026-12-24', '2026-12-31');
        self::assertFalse($guest->isInForceAt(new \DateTimeImmutable('2026-12-23')));
        self::assertTrue($guest->isInForceAt(new \DateTimeImmutable('2026-12-31 23:00')));
        self::assertFalse($guest->isInForceAt(new \DateTimeImmutable('2027-01-01')));
        $guest->revoke(new \DateTimeImmutable('2026-12-25'));
        self::assertFalse($guest->isInForceAt(new \DateTimeImmutable('2026-12-25')));
        $this->expectException(InvalidDemoException::class);
        $guest->revoke(new \DateTimeImmutable('2026-12-26'));
    }

    #[DataProvider('refusedAccesses')]
    public function testTheAccessOfAGuestIsLimited(string $from, string $to): void
    {
        $this->expectException(InvalidDemoException::class);
        self::guest($from, $to);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedAccesses(): iterable
    {
        yield 'already started' => ['2026-12-22', '2026-12-31'];
        yield 'upside down' => ['2026-12-31', '2026-12-24'];
        yield 'too long' => ['2026-12-24', '2027-03-25'];
    }

    private static function guest(string $from, string $to): DemoGuest
    {
        return new DemoGuest(DemoGuestId::make('i'), DemoGameId::make('g'), AccountId::make('gus'), new Day($from), new Day($to), AccountId::make('chloe'), new \DateTimeImmutable('2026-12-23'));
    }

    private static function game(): DemoGame
    {
        return new DemoGame(DemoGameId::make('g'), StructureId::make('fr'), new Label('Jeu fictif'), new Day('2027-03-01'), AccountId::make('chloe'), new \DateTimeImmutable('2026-12-23'));
    }
}
