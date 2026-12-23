<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Report;

/**
 * A measure of the international report. What is null is not published: too few organisations.
 */
final readonly class AnonymisedFigure
{
    /**
     * @param array<string, int> $countries published totals by national association
     * @param int|null           $others    the other associations together
     * @param int|null           $total     of what is published here, not of the network
     * @param bool               $withheld  whether something is not published
     */
    public function __construct(
        public string $indicator,
        public string $measure,
        public array $countries,
        public ?int $others,
        public ?int $total,
        public bool $withheld,
    ) {}
}
