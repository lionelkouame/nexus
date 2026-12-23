<?php

declare(strict_types=1);

namespace App\Application\Service\Expertise;

/**
 * On which side of a request for expertise a person stands. They may be on several.
 */
final readonly class ExpertiseSides
{
    public function __construct(
        public bool $represents,
        public bool $coordinates,
        public bool $contributes,
    ) {}
}
