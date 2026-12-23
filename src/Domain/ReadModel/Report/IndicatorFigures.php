<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Report;

use App\Domain\ValueObject\Report\AnswerState;
use App\Domain\ValueObject\Report\CollectiveMeasure;

/**
 * An indicator of the national report: how many organisations are in each state, never which ones,
 * and the totals of those that share it. A total is null when nobody shares it: it is not zero.
 */
final readonly class IndicatorFigures
{
    /**
     * @param array<string, int>  $answers  organisations by AnswerState
     * @param array<string, ?int> $measures totals by CollectiveMeasure
     */
    public function __construct(
        public string $indicator,
        public array $answers,
        public array $measures,
    ) {}
}
