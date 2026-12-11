<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\ExceptionalAccess;

/**
 * Where an exceptional access stands. An approved access ends by itself at its end time
 * ("expired" is read from the time, never stored).
 */
enum ExceptionalAccessStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Revoked = 'revoked';
}
