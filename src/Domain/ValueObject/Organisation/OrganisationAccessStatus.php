<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Organisation;

/**
 * requested → granted (or refused) → active once the person accepted the commitments; any of the
 * open ones → revoked. Refused and revoked are final: a new access is a new request.
 */
enum OrganisationAccessStatus: string
{
    case Requested = 'requested';
    case Granted = 'granted';
    case Active = 'active';
    case Refused = 'refused';
    case Revoked = 'revoked';

    public function isFinal(): bool
    {
        return self::Refused === $this || self::Revoked === $this;
    }
}
