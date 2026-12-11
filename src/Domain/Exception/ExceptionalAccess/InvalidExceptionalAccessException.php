<?php

declare(strict_types=1);

namespace App\Domain\Exception\ExceptionalAccess;

use App\Domain\Exception\InvalidDataException;

final class InvalidExceptionalAccessException extends InvalidDataException
{
    public static function duration(int $maximum): self
    {
        return new self(\sprintf('An exceptional access lasts between 1 and %d hours.', $maximum));
    }

    public static function role(): self
    {
        return new self('An exceptional access gives the member or coordinator role, never the administration of the structure.');
    }

    public static function justification(): self
    {
        return new self('An exceptional access needs a justification of at least 20 characters.');
    }

    public static function notPending(): self
    {
        return new self('This exceptional access was already decided.');
    }

    public static function notActive(): self
    {
        return new self('This exceptional access is not in force.');
    }

    public static function alreadyHabilitated(): self
    {
        return new self('An authorisation in this structure already gives this access: no exceptional access is needed.');
    }
}
