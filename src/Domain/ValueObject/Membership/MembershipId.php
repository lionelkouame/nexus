<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Membership;

use App\Domain\ValueObject\IdentifierInterface;
use App\Domain\ValueObject\IdentifierTrait;

final readonly class MembershipId implements IdentifierInterface
{
    use IdentifierTrait;
}
