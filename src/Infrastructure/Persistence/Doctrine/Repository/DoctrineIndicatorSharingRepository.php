<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\IndicatorDecision;
use App\Domain\Port\Repository\IndicatorSharingRepositoryInterface;
use App\Domain\ValueObject\Organisation\OrganisationId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineIndicatorSharingRepository implements IndicatorSharingRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function add(IndicatorDecision $decision): void
    {
        $this->entityManager->persist($decision);
        $this->entityManager->flush();
    }

    public function decisionsOf(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(IndicatorDecision::class)->findBy(['organisationId' => $organisationId], ['decidedAt' => 'ASC', 'id' => 'ASC']);
    }
}
