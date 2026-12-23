<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Report;

/**
 * What the organisations of an association allowed it to count over a period.
 */
final readonly class NationalReport
{
    /**
     * @param int                    $organisations admitted today, fictitious ones excluded
     * @param list<IndicatorFigures> $indicators
     */
    public function __construct(
        public string $structureId,
        public string $structureName,
        public string $from,
        public string $to,
        public \DateTimeImmutable $generatedAt,
        public int $organisations,
        public int $fictitiousExcluded,
        public array $indicators,
    ) {}
}
