<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Report;

/**
 * How far an indicator goes. International only ever gets anonymised totals.
 */
enum SharingLevel: string
{
    case None = 'none';
    case National = 'national';
    case International = 'international';

    /**
     * Whether what is shared at this level is allowed at the other one.
     */
    public function includes(self $level): bool
    {
        return match ($this) {
            self::None => false,
            self::National => self::National === $level,
            self::International => self::None !== $level,
        };
    }
}
