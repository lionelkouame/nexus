<?php

declare(strict_types=1);

namespace App\Domain\Exception\Security;

use App\Domain\Exception\ForbiddenException;

final class ActionNotAllowedException extends ForbiddenException
{
    public static function platformAdministratorsOnly(): self
    {
        return new self('Only a platform administrator can perform this action.');
    }

    public static function inactiveAccount(): self
    {
        return new self('An inactive account cannot perform this action.');
    }

    public static function ownExceptionalAccess(): self
    {
        return new self('An exceptional access is approved by another platform administrator than the person who asked for it.');
    }

    public static function secondFactorRequired(): self
    {
        return new self('This sensitive action requires an active two-factor authentication.');
    }

    public static function ownSecondFactor(): self
    {
        return new self('An administrator does not reset their own second factor: deactivate it from your space with a valid code.');
    }

    public static function selfGrant(): self
    {
        return new self('Nobody grants or changes a habilitation for themselves: another administrator must.');
    }

    public static function missingRole(string $role): self
    {
        return new self(\sprintf('This action requires the "%s" authorisation in the structure.', $role));
    }
}
