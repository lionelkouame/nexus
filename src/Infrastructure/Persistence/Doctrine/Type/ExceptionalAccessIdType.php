<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;

/**
 * @extends AbstractIdentifierType<ExceptionalAccessId>
 */
final class ExceptionalAccessIdType extends AbstractIdentifierType
{
    protected function create(string $value): ExceptionalAccessId
    {
        return ExceptionalAccessId::make($value);
    }
}
