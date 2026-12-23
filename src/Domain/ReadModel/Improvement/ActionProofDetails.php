<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * A proof added to an action, and whether it counts for the current round.
 */
final readonly class ActionProofDetails
{
    public function __construct(
        public string $reference,
        public string $addedByName,
        public \DateTimeImmutable $addedAt,
        public bool $current,
    ) {}
}
