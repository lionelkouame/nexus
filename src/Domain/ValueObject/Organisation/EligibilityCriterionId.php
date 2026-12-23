<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Organisation;

use App\Domain\ValueObject\IdentifierInterface;
use App\Domain\ValueObject\IdentifierTrait;

final readonly class EligibilityCriterionId implements IdentifierInterface
{
    use IdentifierTrait;
}
