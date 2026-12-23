<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report;

use App\Domain\ReadModel\Report\IndicatorDecisionDetails;

final readonly class IndicatorDecisionOutput
{
    public function __construct(
        public string $indicator,
        public string $level,
        public string $decidedByName,
        public string $decidedAt,
    ) {}

    public static function fromReadModel(IndicatorDecisionDetails $decision): self
    {
        return new self(
            $decision->indicator,
            $decision->level,
            $decision->decidedByName,
            $decision->decidedAt->format(\DATE_ATOM),
        );
    }
}
