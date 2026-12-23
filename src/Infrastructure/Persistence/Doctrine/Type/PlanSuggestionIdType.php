<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Improvement\PlanSuggestionId;

/**
 * @extends AbstractIdentifierType<PlanSuggestionId>
 */
final class PlanSuggestionIdType extends AbstractIdentifierType
{
    protected function create(string $value): PlanSuggestionId
    {
        return PlanSuggestionId::make($value);
    }
}
