<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report;

use App\Domain\ReadModel\Report\NationalReport;

final readonly class NationalReportOutput
{
    /**
     * @param list<IndicatorFiguresOutput> $indicators
     */
    public function __construct(
        public string $structureId,
        public string $structureName,
        public string $from,
        public string $to,
        public string $generatedAt,
        public int $organisations,
        public int $fictitiousExcluded,
        public array $indicators,
    ) {}

    public static function fromReadModel(NationalReport $report): self
    {
        return new self(
            $report->structureId,
            $report->structureName,
            $report->from,
            $report->to,
            $report->generatedAt->format(\DATE_ATOM),
            $report->organisations,
            $report->fictitiousExcluded,
            array_map(IndicatorFiguresOutput::fromReadModel(...), $report->indicators),
        );
    }
}
