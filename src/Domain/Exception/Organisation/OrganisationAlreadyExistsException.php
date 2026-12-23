<?php

declare(strict_types=1);

namespace App\Domain\Exception\Organisation;

use App\Domain\Exception\AlreadyExistException;

final class OrganisationAlreadyExistsException extends AlreadyExistException
{
    public static function withLegalIdentifier(): self
    {
        return new self('An organisation with this legal identifier is already registered in this structure.');
    }

    public static function openAccess(): self
    {
        return new self('This person already has an open access to the space of this organisation.');
    }
}
