<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch;

use App\Domain\ReadModel\Watch\SourceChangeDetails;

final readonly class SourceChangeOutput
{
    public function __construct(
        public string $id,
        public int $number,
        public string $nature,
        public string $status,
        public string $reference,
        public string $summary,
        public ?string $limits,
        public ?string $publishedOn,
        public ?string $inForceOn,
        public ?string $appliesOn,
        public ?string $transposedBy,
        public string $reportedByName,
        public string $reportedAt,
    ) {}

    public static function fromReadModel(SourceChangeDetails $change): self
    {
        return new self($change->id, $change->number, $change->nature, $change->status, $change->reference, $change->summary, $change->limits, $change->publishedOn, $change->inForceOn, $change->appliesOn, $change->transposedBy, $change->reportedByName, $change->reportedAt->format(\DATE_ATOM));
    }
}
