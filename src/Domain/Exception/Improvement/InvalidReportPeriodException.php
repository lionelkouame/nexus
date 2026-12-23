<?php

declare(strict_types=1);

namespace App\Domain\Exception\Improvement;

use App\Domain\Exception\InvalidDataException;

final class InvalidReportPeriodException extends InvalidDataException
{
    public static function completeQuarter(): self
    {
        return new self('An international report is about a finished quarter, written like "2026-Q3".');
    }

    public static function order(): self
    {
        return new self('The period starts before it ends, and ends today at the latest.');
    }
}
