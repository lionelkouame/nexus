<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Watch;

use App\Domain\ValueObject\Shared\Day;

/**
 * How often an authorised source is to be checked.
 */
enum CheckFrequency: string
{
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Yearly = 'yearly';

    public function nextAfter(\DateTimeImmutable $check): Day
    {
        return Day::of($check->add(new \DateInterval(match ($this) {
            self::Weekly => 'P7D',
            self::Monthly => 'P30D',
            self::Quarterly => 'P91D',
            self::Yearly => 'P365D',
        })));
    }
}
