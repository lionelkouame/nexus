<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Clock\MockClock;

/**
 * Moves the global clock while the fixtures load, so that the demo data has a past: the use cases
 * read their time from it, and date what they record accordingly. Always call back() at the end.
 */
final class DemoClock
{
    private static ?ClockInterface $present = null;

    /**
     * @param int    $day  days from today, negative in the past
     * @param string $time hour of that day (UTC), never later than now for today
     */
    public static function travel(int $day, string $time = '10:00'): void
    {
        self::$present ??= Clock::get();
        $moment = new \DateTimeImmutable('today')->modify(\sprintf('%+d days %s', $day, $time));
        $now = new \DateTimeImmutable();
        Clock::set(new MockClock($day <= 0 && $moment > $now ? $now : $moment));
    }

    public static function back(): void
    {
        if (null !== self::$present) {
            Clock::set(self::$present);
            self::$present = null;
        }
    }
}
