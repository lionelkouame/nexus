<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Entity\ExceptionalAccessUse;
use App\Domain\Exception\ExceptionalAccess\ExceptionalAccessNotFoundException;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessStatus;
use App\Domain\ValueObject\Structure\StructureId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineExceptionalAccessRepository implements ExceptionalAccessRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(ExceptionalAccess $access): void
    {
        $this->entityManager->persist($access);
        $this->entityManager->flush();
    }

    public function get(ExceptionalAccessId $id): ExceptionalAccess
    {
        return $this->entityManager->find(ExceptionalAccess::class, $id->value()) ?? throw ExceptionalAccessNotFoundException::withId($id->value());
    }

    public function activeFor(AccountId $accountId, StructureId $structureId, \DateTimeImmutable $now): ?ExceptionalAccess
    {
        $approved = $this->entityManager->getRepository(ExceptionalAccess::class)->findBy(['beneficiaryId' => $accountId, 'structureId' => $structureId, 'status' => ExceptionalAccessStatus::Approved]);
        foreach ($approved as $access) {
            if ($access->isActiveAt($now)) {
                return $access;
            }
        }

        return null;
    }

    public function all(): array
    {
        return $this->entityManager->getRepository(ExceptionalAccess::class)->findBy([], ['requestedAt' => 'DESC']);
    }

    public function addUse(ExceptionalAccessUse $use): void
    {
        $this->entityManager->persist($use);
        $this->entityManager->flush();
    }

    public function usesOf(ExceptionalAccessId $id): array
    {
        $uses = $this->entityManager->getRepository(ExceptionalAccessUse::class)->findBy(['accessId' => $id], ['usedAt' => 'DESC']);

        return array_map(static fn (ExceptionalAccessUse $use): \DateTimeImmutable => $use->usedAt(), $uses);
    }
}
