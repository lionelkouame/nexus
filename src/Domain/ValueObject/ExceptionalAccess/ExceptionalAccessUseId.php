<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\ExceptionalAccess;

use App\Domain\ValueObject\IdentifierInterface;
use App\Domain\ValueObject\IdentifierTrait;

final readonly class ExceptionalAccessUseId implements IdentifierInterface
{
    use IdentifierTrait;
}
