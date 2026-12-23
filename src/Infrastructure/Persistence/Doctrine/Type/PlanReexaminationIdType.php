<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Improvement\PlanReexaminationId;

/**
 * @extends AbstractIdentifierType<PlanReexaminationId>
 */
final class PlanReexaminationIdType extends AbstractIdentifierType
{
    protected function create(string $value): PlanReexaminationId
    {
        return PlanReexaminationId::make($value);
    }
}
