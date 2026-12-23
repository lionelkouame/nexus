<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * A person who can be put in charge of an action: an access in force to the space.
 */
final readonly class PlanPerson
{
    public function __construct(
        public string $accessId,
        public string $name,
    ) {}
}
