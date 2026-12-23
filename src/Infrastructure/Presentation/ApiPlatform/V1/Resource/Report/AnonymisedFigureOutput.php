<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report;

use App\Domain\ReadModel\Report\AnonymisedFigure;

final readonly class AnonymisedFigureOutput
{
    /**
     * @param array<string, int> $countries
     */
    public function __construct(
        public string $indicator,
        public string $measure,
        public array $countries,
        public ?int $others,
        public ?int $total,
        public bool $withheld,
    ) {}

    public static function fromReadModel(AnonymisedFigure $figure): self
    {
        return new self(
            $figure->indicator,
            $figure->measure,
            $figure->countries,
            $figure->others,
            $figure->total,
            $figure->withheld,
        );
    }
}
