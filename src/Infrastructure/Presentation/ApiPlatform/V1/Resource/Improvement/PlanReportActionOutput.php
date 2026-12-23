<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanReportAction;

final readonly class PlanReportActionOutput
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

    public static function fromReadModel(PlanReportAction $action): self
    {
        return new self(
            $action->title,
            $action->responsibleName,
            $action->progress,
            $action->dueOn,
            $action->postponed,
            $action->expectedProof,
            $action->proofs,
        );
    }
}
