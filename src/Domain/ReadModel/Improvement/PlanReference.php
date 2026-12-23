<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * A reference in use in the association, from its watch of official sources.
 */
final readonly class PlanReference
{
    public function __construct(
        public string $id,
        public string $reference,
        public string $source,
        public ?string $publishedOn,
    ) {}
}
