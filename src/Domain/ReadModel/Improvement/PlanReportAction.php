<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * One action in a private report, as it stood at the end of the period.
 */
final readonly class PlanReportAction
{
    public function __construct(
        public string $title,
        public string $responsibleName,
        public string $progress,
        public ?string $dueOn,
        public bool $postponed,
        public string $expectedProof,
        public int $proofs,
    ) {}
}
