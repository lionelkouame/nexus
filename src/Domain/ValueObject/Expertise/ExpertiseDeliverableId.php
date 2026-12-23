<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Expertise;

use App\Domain\ValueObject\IdentifierInterface;
use App\Domain\ValueObject\IdentifierTrait;

final readonly class ExpertiseDeliverableId implements IdentifierInterface
{
    use IdentifierTrait;
}
