<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Watch;

use App\Domain\ValueObject\IdentifierInterface;
use App\Domain\ValueObject\IdentifierTrait;

final readonly class WatchedSourceId implements IdentifierInterface
{
    use IdentifierTrait;
}
