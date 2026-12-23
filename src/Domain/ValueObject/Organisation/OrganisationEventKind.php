<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Organisation;

/**
 * What happened to an organisation, its eligibility or the accesses to its space.
 */
enum OrganisationEventKind: string
{
    case Registered = 'registered';
    case Admitted = 'admitted';
    case Suspended = 'suspended';
    case Reinstated = 'reinstated';
    case Ended = 'ended';
    case CriterionMet = 'criterion_met';
    case CriterionNotMet = 'criterion_not_met';
    case Eligible = 'eligible';
    case NotEligible = 'not_eligible';
    case RepresentativeDesignated = 'representative_designated';
    case AccessRequested = 'access_requested';
    case AccessGranted = 'access_granted';
    case AccessRefused = 'access_refused';
    case AccessAccepted = 'access_accepted';
    case AccessRevoked = 'access_revoked';
}
