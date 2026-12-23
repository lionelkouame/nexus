<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanMeasures;

/**
 * "doneRate" and "verifiedRate" are percentages of "retained"; null when they cannot be worked out.
 */
final readonly class PlanMeasuresOutput
{
    public function __construct(
        public string $on,
        public int $retained,
        public int $verified,
        public int $declared,
        public int $openOnTime,
        public int $openLate,
        public int $openWithoutDueDate,
        public int $abandoned,
        public int $postponed,
        public ?float $doneRate,
        public ?float $verifiedRate,
    ) {}

    public static function fromReadModel(PlanMeasures $measures): self
    {
        return new self(
            $measures->on,
            $measures->retained,
            $measures->verified,
            $measures->declared,
            $measures->openOnTime,
            $measures->openLate,
            $measures->openWithoutDueDate,
            $measures->abandoned,
            $measures->postponed,
            $measures->doneRate,
            $measures->verifiedRate,
        );
    }
}
