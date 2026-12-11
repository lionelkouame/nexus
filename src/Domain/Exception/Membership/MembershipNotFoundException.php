<?php

declare(strict_types=1);

namespace App\Domain\Exception\Membership;

use App\Domain\Exception\NotFoundException;

final class MembershipNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Membership "%s" not found.', $id));
    }
}
