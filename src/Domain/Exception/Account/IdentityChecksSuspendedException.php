<?php

declare(strict_types=1);

namespace App\Domain\Exception\Account;

use App\Domain\Exception\TooManyAttemptsException;

/**
 * The account gave too many wrong codes or passwords in a row.
 */
final class IdentityChecksSuspendedException extends TooManyAttemptsException
{
    public static function forMinutes(int $minutes): self
    {
        return new self(\sprintf('Too many failed attempts: try again in %d minutes at most.', $minutes));
    }
}
