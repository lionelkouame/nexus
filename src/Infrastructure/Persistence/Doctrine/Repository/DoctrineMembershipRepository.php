<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\Membership;
use App\Domain\Exception\Membership\MembershipNotFoundException;
use App\Domain\Port\Repository\MembershipRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Membership\MembershipId;
use App\Domain\ValueObject\Structure\StructureId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineMembershipRepository implements MembershipRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(Membership $membership): void
    {
        $this->entityManager->persist($membership);
        $this->entityManager->flush();
    }

    public function get(MembershipId $id): Membership
    {
        return $this->entityManager->find(Membership::class, $id->value()) ?? throw MembershipNotFoundException::withId($id->value());
    }

    public function find(AccountId $accountId, StructureId $structureId): ?Membership
    {
        return $this->entityManager->getRepository(Membership::class)->findOneBy(['accountId' => $accountId, 'structureId' => $structureId]);
    }

    public function ofAccount(AccountId $accountId): array
    {
        return $this->entityManager->getRepository(Membership::class)->findBy(['accountId' => $accountId], ['effectiveFrom' => 'ASC']);
    }

    public function ofStructure(StructureId $structureId): array
    {
        return $this->entityManager->getRepository(Membership::class)->findBy(['structureId' => $structureId], ['effectiveFrom' => 'ASC']);
    }
}
