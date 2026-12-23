<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

use App\Domain\Exception\Improvement\InvalidReportPeriodException;
use App\Domain\ValueObject\Shared\Day;

/**
 * The days a report is about, both included.
 */
final readonly class ReportPeriod
{
    /**
     * @throws InvalidReportPeriodException
     */
    public function __construct(
        public Day $from,
        public Day $to,
        Day $today,
    ) {
        if ($to->isBefore($from) || $to->isAfter($today)) {
            throw InvalidReportPeriodException::order();
        }
    }

    public function contains(\DateTimeImmutable $moment): bool
    {
        $day = Day::of($moment);

        return !$day->isBefore($this->from) && !$day->isAfter($this->to);
    }

    public function dayBefore(): Day
    {
        return Day::of(new \DateTimeImmutable($this->from->value())->modify('-1 day'));
    }
}
