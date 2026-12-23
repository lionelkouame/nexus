<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Organisation\OrganisationCheckId;

/**
 * @extends AbstractIdentifierType<OrganisationCheckId>
 */
final class OrganisationCheckIdType extends AbstractIdentifierType
{
    protected function create(string $value): OrganisationCheckId
    {
        return OrganisationCheckId::make($value);
    }
}
