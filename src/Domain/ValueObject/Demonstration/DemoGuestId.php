<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Demonstration;

use App\Domain\ValueObject\IdentifierInterface;
use App\Domain\ValueObject\IdentifierTrait;

final readonly class DemoGuestId implements IdentifierInterface
{
    use IdentifierTrait;
}
