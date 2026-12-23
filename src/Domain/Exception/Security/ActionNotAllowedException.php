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
        return new self('An exceptional access is approved by the competent authority of the structure, never by the person who asked for it.');
    }

    public static function exceptionalAccessesNotVisible(): self
    {
        return new self('Exceptional accesses are read by the platform administrators and by the competent authority of the structure concerned.');
    }

    public static function secondFactorMandatory(): self
    {
        return new self('An administrative or privileged account keeps its two-factor authentication: the role, mandate or delegation must be given up first.');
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

    public static function ownDocumentVersion(): self
    {
        return new self('Nobody approves a document version they wrote or rewrote: another administrator of the structure must.');
    }

    public static function ownSourceChange(): self
    {
        return new self('Nobody validates or rejects a source change they reported: another coordinator of the structure must.');
    }

    public static function ownActionDeclaration(): self
    {
        return new self('An action is verified by someone else than the person who declared it done.');
    }

    public static function representativesOnly(): self
    {
        return new self('Only a representative of the organisation may do this.');
    }

    public static function personConcernedOnly(): self
    {
        return new self('Only the person concerned accepts the commitments of an access.');
    }

    public static function ownOrganisationAccess(): self
    {
        return new self('Nobody opens an access to the space of an organisation for themselves, nor grants the one they asked for.');
    }

    public static function ownExpertiseRequest(): self
    {
        return new self('Nobody decides on the request of an organisation they represent.');
    }

    public static function ownDeliverable(): self
    {
        return new self('A deliverable is reviewed by someone else than its author.');
    }

    public static function assignedExpertsOnly(): self
    {
        return new self('Only a person assigned to the mission submits its deliverable.');
    }

    public static function ownMandate(): self
    {
        return new self('Nobody records or ends their own mandate: another administrator must, from the decision of the competent instance.');
    }

    public static function selfDelegation(): self
    {
        return new self('Nobody delegates a power to themselves.');
    }

    public static function competentAuthorityOnly(): self
    {
        return new self('This decision belongs to the competent authority of the structure: the holder of a mandate that gives this power, or a person they expressly delegated it to. A technical role does not give it.');
    }

    public static function missingRole(string $role): self
    {
        return new self(\sprintf('This action requires the "%s" authorisation in the structure.', $role));
    }
}
