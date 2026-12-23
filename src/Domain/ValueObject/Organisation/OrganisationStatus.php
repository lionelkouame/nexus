<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Organisation;

/**
 * candidate → admitted ⇄ suspended, and any of them → ended, which is final. Only an admitted
 * organisation has an open space.
 */
enum OrganisationStatus: string
{
    case Candidate = 'candidate';
    case Admitted = 'admitted';
    case Suspended = 'suspended';
    case Ended = 'ended';
}
