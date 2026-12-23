<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * The private report of an organisation over a period: measures at its end and just before it, for
 * comparison, what was decided in between, and what is to be reviewed today.
 */
final readonly class PlanReport
{
    /**
     * @param array<string, int>     $decided         number of events of the period, by kind
     * @param list<PlanReportAction> $actions
     * @param int                    $reviewsToCome   reviews planned, as of today
     * @param int                    $reviewsLate     reviews past their day, as of today
     * @param int                    $toReexamine     suggestions whose reference evolved, as of today
     * @param int                    $undecided       suggestions waiting for a decision, as of today
     */
    public function __construct(
        public string $organisationId,
        public string $organisationName,
        public string $from,
        public string $to,
        public \DateTimeImmutable $generatedAt,
        public PlanMeasures $measures,
        public PlanMeasures $before,
        public array $decided,
        public array $actions,
        public int $reviewsToCome,
        public int $reviewsLate,
        public int $toReexamine,
        public int $undecided,
    ) {}
}
