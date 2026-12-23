<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Organisation\OrganisationAccessId;

/**
 * @extends AbstractIdentifierType<OrganisationAccessId>
 */
final class OrganisationAccessIdType extends AbstractIdentifierType
{
    protected function create(string $value): OrganisationAccessId
    {
        return OrganisationAccessId::make($value);
    }
}
