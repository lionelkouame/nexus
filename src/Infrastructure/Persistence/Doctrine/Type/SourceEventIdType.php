<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Watch\SourceEventId;

/**
 * @extends AbstractIdentifierType<SourceEventId>
 */
final class SourceEventIdType extends AbstractIdentifierType
{
    protected function create(string $value): SourceEventId
    {
        return SourceEventId::make($value);
    }
}
