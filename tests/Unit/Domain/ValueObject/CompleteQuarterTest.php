<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject;

use App\Domain\Exception\Improvement\InvalidReportPeriodException;
use App\Domain\ValueObject\Report\CompleteQuarter;
use App\Domain\ValueObject\Shared\Day;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CompleteQuarterTest extends TestCase
{
    #[DataProvider('days')]
    public function testTheLastQuarterIsFinished(string $today, string $quarter, string $from, string $to): void
    {
        $last = CompleteQuarter::last(new Day($today));
        self::assertSame([$quarter, $from, $to], [$last->value, $last->firstDay()->value(), $last->lastDay()->value()]);
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function days(): iterable
    {
        yield 'end of a year' => ['2026-12-31', '2026-Q3', '2026-07-01', '2026-09-30'];
        yield 'first day of a year' => ['2027-01-01', '2026-Q4', '2026-10-01', '2026-12-31'];
        yield 'end of a long month' => ['2026-05-31', '2026-Q1', '2026-01-01', '2026-03-31'];
    }

    #[DataProvider('refused')]
    public function testAnyOtherPeriodIsRefused(string $value): void
    {
        $this->expectException(InvalidReportPeriodException::class);
        new CompleteQuarter($value, new Day('2026-12-23'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refused(): iterable
    {
        yield 'running' => ['2026-Q4'];
        yield 'to come' => ['2027-Q1'];
        yield 'not a quarter' => ['2026-Q5'];
        yield 'a month' => ['2026-07'];
    }
}
