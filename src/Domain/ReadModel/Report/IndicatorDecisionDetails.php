<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Report;

final readonly class IndicatorDecisionDetails
{
    public function __construct(
        public string $indicator,
        public string $level,
        public string $decidedByName,
        public \DateTimeImmutable $decidedAt,
    ) {}
}
