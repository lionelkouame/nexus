<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Report;

/**
 * The anonymised totals of the network over a finished quarter.
 */
final readonly class InternationalReport
{
    /**
     * @param list<AnonymisedFigure> $figures
     */
    public function __construct(
        public string $quarter,
        public string $from,
        public string $to,
        public \DateTimeImmutable $generatedAt,
        public int $threshold,
        public array $figures,
    ) {}
}
