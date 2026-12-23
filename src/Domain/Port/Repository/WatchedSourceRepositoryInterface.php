<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\SourceChange;
use App\Domain\Entity\SourceEvent;
use App\Domain\Entity\WatchedSource;
use App\Domain\Exception\Watch\SourceChangeNotFoundException;
use App\Domain\Exception\Watch\WatchedSourceNotFoundException;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\SourceChangeId;
use App\Domain\ValueObject\Watch\WatchedSourceId;

/**
 * Watched sources of the structures, the changes seen in them and their history (LOT 04, § 3).
 */
interface WatchedSourceRepositoryInterface
{
    public function save(WatchedSource $source): void;

    /**
     * @throws WatchedSourceNotFoundException
     */
    public function get(WatchedSourceId $id): WatchedSource;

    /**
     * @return list<WatchedSource> ordered by name
     */
    public function ofStructure(StructureId $structureId): array;

    public function saveChange(SourceChange $change): void;

    /**
     * @throws SourceChangeNotFoundException
     */
    public function getChange(SourceChangeId $id): SourceChange;

    /**
     * @return list<SourceChange> from the most recent number
     */
    public function changesOf(WatchedSourceId $sourceId): array;

    /**
     * @return list<SourceChange>
     */
    public function changesWithStatus(WatchedSourceId $sourceId, ChangeStatus $status): array;

    public function addEvent(SourceEvent $event): void;

    /**
     * @return list<SourceEvent> from the most recent
     */
    public function eventsOf(WatchedSourceId $sourceId): array;
}
