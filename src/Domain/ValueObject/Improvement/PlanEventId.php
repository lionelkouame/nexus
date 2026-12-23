<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

use App\Domain\ValueObject\IdentifierInterface;
use App\Domain\ValueObject\IdentifierTrait;

final readonly class PlanEventId implements IdentifierInterface
{
    use IdentifierTrait;
}
