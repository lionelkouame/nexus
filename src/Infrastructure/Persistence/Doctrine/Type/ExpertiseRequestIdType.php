<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Expertise\ExpertiseRequestId;

/**
 * @extends AbstractIdentifierType<ExpertiseRequestId>
 */
final class ExpertiseRequestIdType extends AbstractIdentifierType
{
    protected function create(string $value): ExpertiseRequestId
    {
        return ExpertiseRequestId::make($value);
    }
}
