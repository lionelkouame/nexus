<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Improvement\PlanEventId;

/**
 * @extends AbstractIdentifierType<PlanEventId>
 */
final class PlanEventIdType extends AbstractIdentifierType
{
    protected function create(string $value): PlanEventId
    {
        return PlanEventId::make($value);
    }
}
