<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Demonstration;

final readonly class DemoGameSummary
{
    public function __construct(
        public string $id,
        public string $name,
        public string $referenceOn,
        public int $elapsedDays,
        public bool $manages,
    ) {}
}
