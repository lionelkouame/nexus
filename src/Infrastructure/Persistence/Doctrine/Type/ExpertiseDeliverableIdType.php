<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Expertise\ExpertiseDeliverableId;

/**
 * @extends AbstractIdentifierType<ExpertiseDeliverableId>
 */
final class ExpertiseDeliverableIdType extends AbstractIdentifierType
{
    protected function create(string $value): ExpertiseDeliverableId
    {
        return ExpertiseDeliverableId::make($value);
    }
}
