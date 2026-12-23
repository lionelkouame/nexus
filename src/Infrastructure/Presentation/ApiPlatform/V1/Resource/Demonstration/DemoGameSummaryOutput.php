<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration;

use App\Domain\ReadModel\Demonstration\DemoGameSummary;

final readonly class DemoGameSummaryOutput
{
    public function __construct(
        public string $id,
        public string $name,
        public string $referenceOn,
        public int $elapsedDays,
        public bool $manages,
    ) {}

    public static function fromReadModel(DemoGameSummary $game): self
    {
        return new self(
            $game->id,
            $game->name,
            $game->referenceOn,
            $game->elapsedDays,
            $game->manages,
        );
    }
}
