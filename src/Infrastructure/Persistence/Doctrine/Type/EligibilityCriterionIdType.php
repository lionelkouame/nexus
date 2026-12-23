<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Organisation\EligibilityCriterionId;

/**
 * @extends AbstractIdentifierType<EligibilityCriterionId>
 */
final class EligibilityCriterionIdType extends AbstractIdentifierType
{
    protected function create(string $value): EligibilityCriterionId
    {
        return EligibilityCriterionId::make($value);
    }
}
