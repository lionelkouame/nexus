<?php

declare(strict_types=1);

namespace App\Domain\Exception\System;

use App\Domain\Exception\ServiceUnavailableException;

final class DatabaseUnavailableException extends ServiceUnavailableException
{
    public static function create(): self
    {
        return new self('The database does not answer.');
    }
}
