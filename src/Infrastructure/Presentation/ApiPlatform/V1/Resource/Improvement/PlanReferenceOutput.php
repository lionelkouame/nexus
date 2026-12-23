<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanReference;

final readonly class PlanReferenceOutput
{
    public function __construct(
        public string $id,
        public string $reference,
        public string $source,
        public ?string $publishedOn,
    ) {}

    public static function fromReadModel(PlanReference $reference): self
    {
        return new self(
            $reference->id,
            $reference->reference,
            $reference->source,
            $reference->publishedOn,
        );
    }
}
