<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Membership;

/**
 * The category of a membership (requirement ID-03). "Expert volunteer" is decided by an
 * administrator of the structure, never given by the acceptance of an application.
 */
enum MembershipCategory: string
{
    case Volunteer = 'volunteer';
    case ExpertVolunteer = 'expert_volunteer';
    case BenefactorPerson = 'benefactor_person';
    case BenefactorOrganisation = 'benefactor_organisation';
    case Honorary = 'honorary';
}
