<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Demonstration\DemoGuestId;

/**
 * @extends AbstractIdentifierType<DemoGuestId>
 */
final class DemoGuestIdType extends AbstractIdentifierType
{
    protected function create(string $value): DemoGuestId
    {
        return DemoGuestId::make($value);
    }
}
