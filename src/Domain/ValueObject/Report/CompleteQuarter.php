<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Report;

use App\Domain\Exception\Improvement\InvalidReportPeriodException;
use App\Domain\ValueObject\Shared\Day;

/**
 * A finished calendar quarter ("2026-Q3"). International reports are about no other period: two
 * periods that overlap would let an organisation be found by difference.
 */
final readonly class CompleteQuarter
{
    /**
     * @throws InvalidReportPeriodException
     */
    public function __construct(
        public string $value,
        Day $today,
    ) {
        if (1 !== preg_match('/^20\d{2}-Q[1-4]$/', $value) || !$this->lastDay()->isBefore($today)) {
            throw InvalidReportPeriodException::completeQuarter();
        }
    }

    /**
     * @throws InvalidReportPeriodException
     */
    public static function last(Day $today): self
    {
        $date = new \DateTimeImmutable($today->value());
        $end = $date->modify(\sprintf('first day of -%d months', ((int) $date->format('n') - 1) % 3 + 1));

        return new self(\sprintf('%s-Q%d', $end->format('Y'), intdiv((int) $end->format('n') - 1, 3) + 1), $today);
    }

    public function firstDay(): Day
    {
        return Day::of(new \DateTimeImmutable(\sprintf('%s-%02d-01', substr($this->value, 0, 4), 3 * (int) substr($this->value, -1) - 2)));
    }

    public function lastDay(): Day
    {
        return Day::of(new \DateTimeImmutable($this->firstDay()->value())->modify('+3 months -1 day'));
    }
}
