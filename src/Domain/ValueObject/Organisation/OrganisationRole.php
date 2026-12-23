<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Organisation;

/**
 * What a person is in the private space of an organisation. The representative asks for the
 * accesses of the others and withdraws them. It is no role in the structures of the network.
 */
enum OrganisationRole: string
{
    case Representative = 'representative';
    case User = 'user';
}
