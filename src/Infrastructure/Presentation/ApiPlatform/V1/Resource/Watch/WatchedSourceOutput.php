<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch;

use App\Domain\ReadModel\Watch\WatchedSourceDetails;

final readonly class WatchedSourceOutput
{
    /**
     * @param list<SourceChangeOutput> $changes
     * @param list<SourceEventOutput>  $history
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
        public ?string $lastCheckedAt,
        public bool $lastCheckFailed,
        public ?string $nextCheckOn,
        public bool $due,
        public ?SourceChangeOutput $active,
        public array $changes,
        public array $history,
    ) {}

    public static function fromReadModel(WatchedSourceDetails $source): self
    {
        return new self(
            $source->id,
            $source->structureId,
            $source->name,
            $source->publisher,
            $source->address,
            $source->territory,
            $source->frequency,
            $source->status,
            $source->lastCheckedAt?->format(\DATE_ATOM),
            $source->lastCheckFailed,
            $source->nextCheckOn,
            $source->due,
            null === $source->active ? null : SourceChangeOutput::fromReadModel($source->active),
            array_map(SourceChangeOutput::fromReadModel(...), $source->changes),
            array_map(SourceEventOutput::fromReadModel(...), $source->history),
        );
    }
}
