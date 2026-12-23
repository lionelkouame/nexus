<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration;

use App\Domain\ReadModel\Demonstration\DemoAction;

final readonly class DemoActionOutput
{
    public function __construct(
        public string $code,
        public string $progress,
        public string $dueOn,
        public int $proofs,
        public bool $proofCurrent,
        public bool $toReexamine,
    ) {}

    public static function fromReadModel(DemoAction $action): self
    {
        return new self(
            $action->code,
            $action->progress,
            $action->dueOn,
            $action->proofs,
            $action->proofCurrent,
            $action->toReexamine,
        );
    }
}
