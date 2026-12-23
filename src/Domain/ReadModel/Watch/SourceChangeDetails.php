<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Watch;

use App\Domain\Entity\SourceChange;

/**
 * A date left null is not known, and is shown as such.
 */
final readonly class SourceChangeDetails
{
    /**
     * @param bool $reportedByReader whether the reader reported it (then they may not validate it)
     */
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
        public \DateTimeImmutable $reportedAt,
        public bool $reportedByReader,
    ) {}

    public static function of(SourceChange $change, string $reportedByName, bool $reportedByReader): self
    {
        $dates = $change->dates();

        return new self($change->id()->value(), $change->number(), $change->nature()->value, $change->status()->value, $change->reference()->value(), $change->summary()->value(), $change->limits()?->value(), $dates->publishedOn?->value(), $dates->inForceOn?->value(), $dates->appliesOn?->value(), $dates->transposedBy?->value(), $reportedByName, $change->reportedAt(), $reportedByReader);
    }
}
