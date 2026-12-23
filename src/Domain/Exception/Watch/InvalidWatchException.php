<?php

declare(strict_types=1);

namespace App\Domain\Exception\Watch;

use App\Domain\Exception\InvalidDataException;

final class InvalidWatchException extends InvalidDataException
{
    public static function sourceTransition(string $from, string $to): self
    {
        return new self(\sprintf('A watched source cannot go from "%s" to "%s".', $from, $to));
    }

    public static function changeTransition(string $from, string $to): self
    {
        return new self(\sprintf('A source change cannot go from "%s" to "%s".', $from, $to));
    }

    public static function sourceNotAuthorised(): self
    {
        return new self('Only an authorised source is checked and gives references.');
    }

    public static function notAReference(): self
    {
        return new self('A proposal or a repeal cannot become a reference in use.');
    }

    public static function notInForceYet(): self
    {
        return new self('This text is not in force yet: it cannot be used as a reference before its date.');
    }

    public static function reasonRequired(): self
    {
        return new self('Give the reason of a rejection or a withdrawal.');
    }
}
