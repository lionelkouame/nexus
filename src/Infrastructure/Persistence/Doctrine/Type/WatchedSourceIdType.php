<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Watch\WatchedSourceId;

/**
 * @extends AbstractIdentifierType<WatchedSourceId>
 */
final class WatchedSourceIdType extends AbstractIdentifierType
{
    protected function create(string $value): WatchedSourceId
    {
        return WatchedSourceId::make($value);
    }
}
