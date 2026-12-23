<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanEvolutionDetails;

final readonly class PlanEvolutionOutput
{
    public function __construct(
        public string $changeId,
        public string $kind,
        public bool $pending,
        public string $sourceName,
        public string $publisher,
        public string $territory,
        public bool $sourceUnreachable,
        public string $nature,
        public string $reference,
        public ?string $summary,
        public ?string $limits,
        public ?string $publishedOn,
        public ?string $inForceOn,
        public ?string $appliesOn,
        public ?string $transposedBy,
        public ?string $outcome,
        public ?string $reason,
        public ?string $reviewOn,
    ) {}

    public static function fromReadModel(PlanEvolutionDetails $evolution): self
    {
        return new self(
            $evolution->changeId,
            $evolution->kind,
            $evolution->pending,
            $evolution->sourceName,
            $evolution->publisher,
            $evolution->territory,
            $evolution->sourceUnreachable,
            $evolution->nature,
            $evolution->reference,
            $evolution->summary,
            $evolution->limits,
            $evolution->publishedOn,
            $evolution->inForceOn,
            $evolution->appliesOn,
            $evolution->transposedBy,
            $evolution->outcome,
            $evolution->reason,
            $evolution->reviewOn,
        );
    }
}
