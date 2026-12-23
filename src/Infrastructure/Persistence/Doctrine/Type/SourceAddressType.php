<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Watch\SourceAddress;

/**
 * @extends AbstractStringValueType<SourceAddress>
 */
final class SourceAddressType extends AbstractStringValueType
{
    protected function fromString(string $value): SourceAddress
    {
        return new SourceAddress($value);
    }

    protected function valueClass(): string
    {
        return SourceAddress::class;
    }
}
