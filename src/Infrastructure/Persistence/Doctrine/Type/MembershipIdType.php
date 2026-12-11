<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Membership\MembershipId;

/**
 * @extends AbstractIdentifierType<MembershipId>
 */
final class MembershipIdType extends AbstractIdentifierType
{
    protected function create(string $value): MembershipId
    {
        return MembershipId::make($value);
    }
}
