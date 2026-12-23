<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Watch\SourceChangeId;

/**
 * @extends AbstractIdentifierType<SourceChangeId>
 */
final class SourceChangeIdType extends AbstractIdentifierType
{
    protected function create(string $value): SourceChangeId
    {
        return SourceChangeId::make($value);
    }
}
