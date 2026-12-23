<?php

declare(strict_types=1);

namespace App\Domain\Exception\Mission;

use App\Domain\Exception\InvalidDataException;

final class InvalidAssignmentException extends InvalidDataException
{
    public static function notAMember(): self
    {
        return new self('Only a member of the structure can be assigned to its missions.');
    }

    public static function withdrawn(): self
    {
        return new self('This member withdrew from the mission: they must volunteer again first.');
    }

    public static function notParticipating(): self
    {
        return new self('This member does not take part in this mission.');
    }

    public static function declarationRequired(): self
    {
        return new self('This mission answers a request for expertise: volunteer with a declaration of interests.');
    }

    public static function notAVolunteer(): self
    {
        return new self('Only a volunteer who declared no conflict of interest can be assigned to this mission.');
    }

    public static function missionOver(): self
    {
        return new self('This mission is over.');
    }

    public static function pastDueDate(): self
    {
        return new self('The due date of a mission cannot be in the past.');
    }
}
