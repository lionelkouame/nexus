<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanReport;

final readonly class PlanReportOutput
{
    /**
     * @param array<string, int> $decided
     * @param list<PlanReportActionOutput> $actions
     */
    public function __construct(
        public string $organisationId,
        public string $organisationName,
        public string $from,
        public string $to,
        public string $generatedAt,
        public PlanMeasuresOutput $measures,
        public PlanMeasuresOutput $before,
        public array $decided,
        public array $actions,
        public int $reviewsToCome,
        public int $reviewsLate,
        public int $toReexamine,
        public int $undecided,
    ) {}

    public static function fromReadModel(PlanReport $report): self
    {
        return new self(
            $report->organisationId,
            $report->organisationName,
            $report->from,
            $report->to,
            $report->generatedAt->format(\DATE_ATOM),
            PlanMeasuresOutput::fromReadModel($report->measures),
            PlanMeasuresOutput::fromReadModel($report->before),
            $report->decided,
            array_map(PlanReportActionOutput::fromReadModel(...), $report->actions),
            $report->reviewsToCome,
            $report->reviewsLate,
            $report->toReexamine,
            $report->undecided,
        );
    }
}
