<?php

declare(strict_types=1);

namespace App\Domain\Exception\Improvement;

use App\Domain\Exception\InvalidDataException;

final class InvalidReportPeriodException extends InvalidDataException
{
    public static function order(): self
    {
        return new self('The period starts before it ends, and ends today at the latest.');
    }
}
