<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Demonstration\DemoGameId;

/**
 * @extends AbstractIdentifierType<DemoGameId>
 */
final class DemoGameIdType extends AbstractIdentifierType
{
    protected function create(string $value): DemoGameId
    {
        return DemoGameId::make($value);
    }
}
