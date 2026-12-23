<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Watch;

use App\Domain\Entity\WatchedSource;

/**
 * A watched source as its reader may see it: a member of the structure sees the active reference
 * only; those who manage the watch also see the other changes and the history. `decides`: the
 * reader authorises or withdraws (an administrator of the structure).
 */
final readonly class WatchedSourceDetails
{
    /**
     * @param list<SourceChangeDetails> $changes from the most recent
     * @param list<SourceEventDetails>  $history from the most recent
     */
    public function __construct(
        public string $id,
        public string $structureId,
        public string $name,
        public string $publisher,
        public string $address,
        public string $territory,
        public string $frequency,
        public string $status,
        public ?\DateTimeImmutable $lastCheckedAt,
        public bool $lastCheckFailed,
        public ?string $nextCheckOn,
        public bool $due,
        public ?SourceChangeDetails $active,
        public array $changes,
        public array $history,
        public bool $managed,
        public bool $decides,
    ) {}

    /**
     * @param list<SourceChangeDetails> $changes
     * @param list<SourceEventDetails>  $history
     */
    public static function of(WatchedSource $source, bool $due, ?SourceChangeDetails $active, array $changes, array $history, bool $managed, bool $decides): self
    {
        return new self($source->id()->value(), $source->structureId()->value(), $source->name()->value(), $source->publisher()->value(), $source->address()->value(), $source->territory()->value(), $source->frequency()->value, $source->status()->value, $source->lastCheckedAt(), $source->lastCheckFailed(), $source->nextCheckOn()?->value(), $due, $active, $changes, $history, $managed, $decides);
    }
}
