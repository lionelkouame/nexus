<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\SourceChange;
use App\Domain\Entity\SourceEvent;
use App\Domain\Entity\WatchedSource;
use App\Domain\Exception\Watch\SourceChangeNotFoundException;
use App\Domain\Exception\Watch\WatchedSourceNotFoundException;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\SourceChangeId;
use App\Domain\ValueObject\Watch\WatchedSourceId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineWatchedSourceRepository implements WatchedSourceRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(WatchedSource $source): void
    {
        $this->entityManager->persist($source);
        $this->entityManager->flush();
    }

    public function get(WatchedSourceId $id): WatchedSource
    {
        return $this->entityManager->find(WatchedSource::class, $id->value()) ?? throw WatchedSourceNotFoundException::withId($id->value());
    }

    public function ofStructure(StructureId $structureId): array
    {
        return $this->entityManager->getRepository(WatchedSource::class)->findBy(['structureId' => $structureId], ['name' => 'ASC']);
    }

    public function saveChange(SourceChange $change): void
    {
        $this->entityManager->persist($change);
        $this->entityManager->flush();
    }

    public function getChange(SourceChangeId $id): SourceChange
    {
        return $this->entityManager->find(SourceChange::class, $id->value()) ?? throw SourceChangeNotFoundException::withId($id->value());
    }

    public function changesOf(WatchedSourceId $sourceId): array
    {
        return $this->entityManager->getRepository(SourceChange::class)->findBy(['sourceId' => $sourceId], ['number' => 'DESC']);
    }

    public function changesWithStatus(WatchedSourceId $sourceId, ChangeStatus $status): array
    {
        return $this->entityManager->getRepository(SourceChange::class)->findBy(['sourceId' => $sourceId, 'status' => $status], ['number' => 'DESC']);
    }

    public function addEvent(SourceEvent $event): void
    {
        $this->entityManager->persist($event);
        $this->entityManager->flush();
    }

    public function eventsOf(WatchedSourceId $sourceId): array
    {
        return $this->entityManager->getRepository(SourceEvent::class)->findBy(['sourceId' => $sourceId], ['occurredAt' => 'DESC', 'id' => 'DESC']);
    }
}
