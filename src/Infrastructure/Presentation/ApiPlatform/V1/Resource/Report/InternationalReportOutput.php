<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report;

use App\Domain\ReadModel\Report\InternationalReport;

final readonly class InternationalReportOutput
{
    /**
     * @param list<AnonymisedFigureOutput> $figures
     */
    public function __construct(
        public string $quarter,
        public string $from,
        public string $to,
        public string $generatedAt,
        public int $threshold,
        public array $figures,
    ) {}

    public static function fromReadModel(InternationalReport $report): self
    {
        return new self(
            $report->quarter,
            $report->from,
            $report->to,
            $report->generatedAt->format(\DATE_ATOM),
            $report->threshold,
            array_map(AnonymisedFigureOutput::fromReadModel(...), $report->figures),
        );
    }
}
