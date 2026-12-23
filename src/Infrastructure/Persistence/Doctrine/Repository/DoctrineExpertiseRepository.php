<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\ExpertCommitment;
use App\Domain\Entity\ExpertiseDeliverable;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Exception\Expertise\ExpertiseDeliverableNotFoundException;
use App\Domain\Exception\Expertise\ExpertiseRequestNotFoundException;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\ValueObject\Expertise\ExpertiseDeliverableId;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Structure\StructureId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineExpertiseRepository implements ExpertiseRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(ExpertiseRequest $request): void
    {
        $this->entityManager->persist($request);
        $this->entityManager->flush();
    }

    public function get(ExpertiseRequestId $id): ExpertiseRequest
    {
        return $this->entityManager->find(ExpertiseRequest::class, $id->value()) ?? throw ExpertiseRequestNotFoundException::withId($id->value());
    }

    public function findByMission(MissionId $missionId): ?ExpertiseRequest
    {
        return $this->entityManager->getRepository(ExpertiseRequest::class)->findOneBy(['missionId' => $missionId]);
    }

    public function ofOrganisation(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(ExpertiseRequest::class)->findBy(['organisationId' => $organisationId], ['submittedAt' => 'DESC', 'id' => 'DESC']);
    }

    public function ofStructure(StructureId $structureId): array
    {
        return $this->entityManager->getRepository(ExpertiseRequest::class)->findBy(['structureId' => $structureId], ['submittedAt' => 'DESC', 'id' => 'DESC']);
    }

    public function addCommitment(ExpertCommitment $commitment): void
    {
        $this->entityManager->persist($commitment);
        $this->entityManager->flush();
    }

    public function commitmentsOf(ExpertiseRequestId $requestId): array
    {
        $last = [];
        foreach ($this->entityManager->getRepository(ExpertCommitment::class)->findBy(['requestId' => $requestId], ['declaredAt' => 'ASC', 'id' => 'ASC']) as $commitment) {
            $last[$commitment->accountId()->value()] = $commitment;
        }

        return array_values($last);
    }

    public function saveDeliverable(ExpertiseDeliverable $deliverable): void
    {
        $this->entityManager->persist($deliverable);
        $this->entityManager->flush();
    }

    public function getDeliverable(ExpertiseDeliverableId $id): ExpertiseDeliverable
    {
        return $this->entityManager->find(ExpertiseDeliverable::class, $id->value()) ?? throw ExpertiseDeliverableNotFoundException::withId($id->value());
    }

    public function deliverablesOf(ExpertiseRequestId $requestId): array
    {
        return $this->entityManager->getRepository(ExpertiseDeliverable::class)->findBy(['requestId' => $requestId], ['number' => 'DESC']);
    }
}
