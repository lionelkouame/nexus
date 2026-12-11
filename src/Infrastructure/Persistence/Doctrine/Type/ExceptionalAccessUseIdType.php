<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessUseId;

/**
 * @extends AbstractIdentifierType<ExceptionalAccessUseId>
 */
final class ExceptionalAccessUseIdType extends AbstractIdentifierType
{
    protected function create(string $value): ExceptionalAccessUseId
    {
        return ExceptionalAccessUseId::make($value);
    }
}
