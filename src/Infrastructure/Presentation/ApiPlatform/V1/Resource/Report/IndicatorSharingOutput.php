<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report;

use App\Domain\ReadModel\Report\IndicatorSharing;

final readonly class IndicatorSharingOutput
{
    /**
     * @param array<string, ?string> $levels
     * @param list<IndicatorDecisionOutput> $decisions
     */
    public function __construct(
        public string $organisationId,
        public array $levels,
        public array $decisions,
    ) {}

    public static function fromReadModel(IndicatorSharing $sharing): self
    {
        return new self(
            $sharing->organisationId,
            $sharing->levels,
            array_map(IndicatorDecisionOutput::fromReadModel(...), $sharing->decisions),
        );
    }
}
