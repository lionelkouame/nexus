<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Expertise;

/**
 * submitted → in progress (a person accepted it) → delivered; or declined, unavailable (no expert) or
 * withdrawn by the organisation. "Late" is not a status: it is deduced from the day wished.
 */
enum ExpertiseStatus: string
{
    case Submitted = 'submitted';
    case InProgress = 'in_progress';
    case Delivered = 'delivered';
    case Declined = 'declined';
    case Unavailable = 'unavailable';
    case Withdrawn = 'withdrawn';

    public function isOpen(): bool
    {
        return self::Submitted === $this || self::InProgress === $this;
    }
}
