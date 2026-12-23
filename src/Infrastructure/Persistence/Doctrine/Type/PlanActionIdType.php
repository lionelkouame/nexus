<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Improvement\PlanActionId;

/**
 * @extends AbstractIdentifierType<PlanActionId>
 */
final class PlanActionIdType extends AbstractIdentifierType
{
    protected function create(string $value): PlanActionId
    {
        return PlanActionId::make($value);
    }
}
