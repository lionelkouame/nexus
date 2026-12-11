<?php

declare(strict_types=1);

namespace App\Domain\Exception\Membership;

use App\Domain\Exception\InvalidDataException;

final class InvalidMembershipChangeException extends InvalidDataException
{
    public static function transition(string $from, string $to): self
    {
        return new self(\sprintf('A membership cannot go from "%s" to "%s".', $from, $to));
    }

    public static function ended(): self
    {
        return new self('An ended membership does not change any more: coming back takes a new application.');
    }

    public static function nothingToChange(): self
    {
        return new self('Give a category or a status to change.');
    }
}
