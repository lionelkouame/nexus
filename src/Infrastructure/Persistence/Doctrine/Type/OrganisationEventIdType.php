<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Organisation\OrganisationEventId;

/**
 * @extends AbstractIdentifierType<OrganisationEventId>
 */
final class OrganisationEventIdType extends AbstractIdentifierType
{
    protected function create(string $value): OrganisationEventId
    {
        return OrganisationEventId::make($value);
    }
}
