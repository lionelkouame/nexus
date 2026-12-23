<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * An evolution of the reference behind a suggestion, to compare with what the suggestion copied. As
 * long as it is only a signal, its content is not validated and is not shown (null).
 */
final readonly class PlanEvolutionDetails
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
}
