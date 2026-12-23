<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report;

use App\Domain\ReadModel\Report\IndicatorFigures;

final readonly class IndicatorFiguresOutput
{
    /**
     * @param array<string, int> $answers
     * @param array<string, ?int> $measures
     */
    public function __construct(
        public string $indicator,
        public array $answers,
        public array $measures,
    ) {}

    public static function fromReadModel(IndicatorFigures $figures): self
    {
        return new self(
            $figures->indicator,
            $figures->answers,
            $figures->measures,
        );
    }
}
