<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Report;

use App\Domain\ValueObject\IdentifierInterface;
use App\Domain\ValueObject\IdentifierTrait;

final readonly class IndicatorDecisionId implements IdentifierInterface
{
    use IdentifierTrait;
}
