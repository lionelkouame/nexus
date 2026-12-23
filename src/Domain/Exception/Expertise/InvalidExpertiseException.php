<?php

declare(strict_types=1);

namespace App\Domain\Exception\Expertise;

use App\Domain\Exception\InvalidDataException;

final class InvalidExpertiseException extends InvalidDataException
{
    public static function transition(string $from, string $to): self
    {
        return new self(\sprintf('This request cannot go from "%s" to "%s".', $from, $to));
    }

    public static function dayInThePast(): self
    {
        return new self('The day wished cannot be in the past.');
    }

    public static function reasonRequired(): self
    {
        return new self('Say why, or what the organisation can use instead.');
    }

    public static function existingWorkRequired(): self
    {
        return new self('Say which existing works were looked for before opening a mission.');
    }

    public static function declarationRequired(): self
    {
        return new self('Say either that you have no conflict of interest, or what it is.');
    }

    public static function notRunning(): self
    {
        return new self('This request is not in progress.');
    }

    public static function alreadyReviewed(): self
    {
        return new self('This version has already been reviewed.');
    }

    public static function versionPending(): self
    {
        return new self('A version is already waiting for its review.');
    }
}
