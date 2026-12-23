<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject;

use App\Domain\Exception\InvalidValueException;
use App\Domain\ValueObject\Improvement\ReminderDelays;
use App\Domain\ValueObject\Improvement\ReminderStep;
use App\Domain\ValueObject\Shared\Day;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * When a reminder of an improvement plan is due (LOT 04, § 2).
 */
final class ReminderDelaysTest extends TestCase
{
    #[DataProvider('waiting')]
    public function testASuggestionWithoutADecisionIsRemindedTwice(string $today, ?ReminderStep $expected): void
    {
        self::assertSame($expected, self::delays()->waitingSince(new Day('2026-12-01'), new Day($today)));
    }

    /**
     * @return iterable<string, array{string, ?ReminderStep}>
     */
    public static function waiting(): iterable
    {
        yield 'six days' => ['2026-12-07', null];
        yield 'seven days' => ['2026-12-08', ReminderStep::WaitingFirst];
        yield 'fourteen days' => ['2026-12-15', ReminderStep::WaitingFirst];
        yield 'fifteen days' => ['2026-12-16', ReminderStep::WaitingSecond];
    }

    #[DataProvider('approaching')]
    public function testADueDateIsRemindedBeforeItComesAndOnceItIsPast(string $today, ?ReminderStep $expected): void
    {
        self::assertSame($expected, self::delays()->dueOn(new Day('2026-12-31'), new Day($today)));
    }

    /**
     * @return iterable<string, array{string, ?ReminderStep}>
     */
    public static function approaching(): iterable
    {
        yield '31 days before' => ['2026-11-30', null];
        yield '30 days before' => ['2026-12-01', ReminderStep::DueEarly];
        yield '7 days before' => ['2026-12-24', ReminderStep::DueNear];
        yield 'the day itself' => ['2026-12-31', ReminderStep::DueNear];
        yield 'the day after' => ['2027-01-01', ReminderStep::Overdue];
    }

    /**
     * @param array{int, int, int, int} $delays
     */
    #[DataProvider('inconsistent')]
    public function testInconsistentDelaysAreRefused(array $delays): void
    {
        $this->expectException(InvalidValueException::class);
        new ReminderDelays(...$delays);
    }

    /**
     * @return iterable<string, array{array{int, int, int, int}}>
     */
    public static function inconsistent(): iterable
    {
        yield 'no delay' => [[0, 15, 30, 7]];
        yield 'second before the first' => [[15, 7, 30, 7]];
        yield 'early after near' => [[7, 15, 7, 30]];
        yield 'too long' => [[7, 400, 30, 7]];
    }

    private static function delays(): ReminderDelays
    {
        return new ReminderDelays(7, 15, 30, 7);
    }
}
