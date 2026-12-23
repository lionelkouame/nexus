<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Expertise;

/**
 * A volunteer seen by the coordination, with the conflict of interest they declared (null: none)
 * and whether they hold the skill asked for, verified (null: no skill was asked for).
 */
final readonly class ExpertiseVolunteer
{
    public function __construct(
        public string $accountId,
        public string $name,
        public ?string $conflict,
        public bool $assigned,
        public ?bool $skillVerified,
    ) {}
}
