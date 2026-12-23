<?php

declare(strict_types=1);

namespace App\Domain\Exception\Demonstration;

use App\Domain\Exception\InvalidDataException;

final class InvalidDemoException extends InvalidDataException
{
    public static function moveNotAllowed(): self
    {
        return new self('This decision is not possible at this point of the game.');
    }

    public static function days(): self
    {
        return new self('Time moves forward by 1 to 60 days at once, and by a year at most: reset the game to go back.');
    }

    public static function guestDates(): self
    {
        return new self('The access of a guest starts today at the earliest, ends after it starts and lasts 90 days at most.');
    }

    public static function unusableAccount(): self
    {
        return new self('No active account can be invited with this address.');
    }

    public static function alreadyInvited(): self
    {
        return new self('This person already has an access to this demonstration.');
    }

    public static function alreadyRevoked(): self
    {
        return new self('This access has already been revoked.');
    }
}
