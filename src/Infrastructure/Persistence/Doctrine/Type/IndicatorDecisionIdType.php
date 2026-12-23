<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Report\IndicatorDecisionId;

/**
 * @extends AbstractIdentifierType<IndicatorDecisionId>
 */
final class IndicatorDecisionIdType extends AbstractIdentifierType
{
    protected function create(string $value): IndicatorDecisionId
    {
        return IndicatorDecisionId::make($value);
    }
}
