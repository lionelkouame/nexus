<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Organisation\OrganisationId;

/**
 * @extends AbstractIdentifierType<OrganisationId>
 */
final class OrganisationIdType extends AbstractIdentifierType
{
    protected function create(string $value): OrganisationId
    {
        return OrganisationId::make($value);
    }
}
