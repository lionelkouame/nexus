<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Membership;

/**
 * Only an active membership gives the rights of a member. Ended is final: coming back takes a new
 * application.
 */
enum MembershipStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Ended = 'ended';
}
