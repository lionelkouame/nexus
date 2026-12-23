<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Demonstration;

/**
 * An action of the game on its current day.
 */
final readonly class DemoAction
{
    public function __construct(
        public string $code,
        public string $progress,
        public string $dueOn,
        public int $proofs,
        public bool $proofCurrent,
        public bool $toReexamine,
    ) {}
}
