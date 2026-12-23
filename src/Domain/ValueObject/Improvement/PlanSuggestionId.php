<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

use App\Domain\ValueObject\IdentifierInterface;
use App\Domain\ValueObject\IdentifierTrait;

final readonly class PlanSuggestionId implements IdentifierInterface
{
    use IdentifierTrait;
}
