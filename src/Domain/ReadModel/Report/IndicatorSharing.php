<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Report;

/**
 * What an organisation shares today, and the decisions that led there.
 */
final readonly class IndicatorSharing
{
    /**
     * @param array<string, ?string>       $levels    by indicator; null: no answer yet
     * @param list<IndicatorDecisionDetails> $decisions from the most recent
     */
    public function __construct(
        public string $organisationId,
        public string $organisationName,
        public array $levels,
        public array $decisions,
    ) {}
}
