<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\DemoGame;
use App\Domain\Entity\DemoGuest;
use App\Domain\Exception\Demonstration\DemoGameNotFoundException;
use App\Domain\Exception\Demonstration\DemoGuestNotFoundException;
use App\Domain\Port\Repository\DemoGameRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Demonstration\DemoGameId;
use App\Domain\ValueObject\Demonstration\DemoGuestId;
use App\Domain\ValueObject\Structure\StructureId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineDemoGameRepository implements DemoGameRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(DemoGame $game): void
    {
        $this->entityManager->persist($game);
        $this->entityManager->flush();
    }

    public function get(DemoGameId $id): DemoGame
    {
        return $this->entityManager->find(DemoGame::class, $id->value()) ?? throw DemoGameNotFoundException::withId($id->value());
    }

    public function ofStructure(StructureId $structureId): array
    {
        return $this->entityManager->getRepository(DemoGame::class)->findBy(['structureId' => $structureId], ['createdAt' => 'DESC', 'id' => 'DESC']);
    }

    public function saveGuest(DemoGuest $guest): void
    {
        $this->entityManager->persist($guest);
        $this->entityManager->flush();
    }

    public function getGuest(DemoGuestId $id): DemoGuest
    {
        return $this->entityManager->find(DemoGuest::class, $id->value()) ?? throw DemoGuestNotFoundException::withId($id->value());
    }

    public function guestsOf(DemoGameId $gameId): array
    {
        return $this->entityManager->getRepository(DemoGuest::class)->findBy(['gameId' => $gameId], ['invitedAt' => 'DESC', 'id' => 'DESC']);
    }

    public function guestsOfAccount(AccountId $accountId): array
    {
        return $this->entityManager->getRepository(DemoGuest::class)->findBy(['accountId' => $accountId], ['invitedAt' => 'DESC', 'id' => 'DESC']);
    }
}
