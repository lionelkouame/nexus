<?php

declare(strict_types=1);

namespace App\Domain\Exception\Account;

use App\Domain\Exception\InvalidDataException;

/**
 * A change of password that is refused.
 */
final class InvalidPasswordChangeException extends InvalidDataException
{
    public static function wrongCurrentPassword(): self
    {
        return new self('The current password is not correct.');
    }

    public static function samePassword(): self
    {
        return new self('The new password must differ from the current one.');
    }
}
