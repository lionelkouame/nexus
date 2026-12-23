<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\EligibilityCriterion;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\OrganisationCheck;
use App\Domain\Entity\OrganisationEvent;
use App\Domain\Exception\Organisation\EligibilityCriterionNotFoundException;
use App\Domain\Exception\Organisation\OrganisationAccessNotFoundException;
use App\Domain\Exception\Organisation\OrganisationAlreadyExistsException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\EligibilityCriterionId;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Organisation\OrganisationStatus;
use App\Domain\ValueObject\Structure\StructureId;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineOrganisationRepository implements OrganisationRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(Organisation $organisation): void
    {
        try {
            $this->entityManager->persist($organisation);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            throw OrganisationAlreadyExistsException::withLegalIdentifier();
        }
    }

    public function get(OrganisationId $id): Organisation
    {
        return $this->entityManager->find(Organisation::class, $id->value()) ?? throw OrganisationNotFoundException::withId($id->value());
    }

    public function ofStructure(StructureId $structureId): array
    {
        return $this->entityManager->getRepository(Organisation::class)->findBy(['structureId' => $structureId], ['name' => 'ASC']);
    }

    public function admitted(): array
    {
        return $this->entityManager->getRepository(Organisation::class)->findBy(['status' => OrganisationStatus::Admitted], ['name' => 'ASC']);
    }

    public function saveAccess(OrganisationAccess $access): void
    {
        $this->entityManager->persist($access);
        $this->entityManager->flush();
    }

    public function getAccess(OrganisationAccessId $id): OrganisationAccess
    {
        return $this->entityManager->find(OrganisationAccess::class, $id->value()) ?? throw OrganisationAccessNotFoundException::withId($id->value());
    }

    public function accessesOf(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(OrganisationAccess::class)->findBy(['organisationId' => $organisationId], ['number' => 'DESC']);
    }

    public function accessesOfAccount(AccountId $accountId, ?OrganisationId $organisationId = null): array
    {
        return $this->entityManager->getRepository(OrganisationAccess::class)->findBy(null === $organisationId ? ['accountId' => $accountId] : ['accountId' => $accountId, 'organisationId' => $organisationId], ['requestedAt' => 'DESC', 'id' => 'DESC']);
    }

    public function saveCriterion(EligibilityCriterion $criterion): void
    {
        $this->entityManager->persist($criterion);
        $this->entityManager->flush();
    }

    public function getCriterion(EligibilityCriterionId $id): EligibilityCriterion
    {
        return $this->entityManager->find(EligibilityCriterion::class, $id->value()) ?? throw EligibilityCriterionNotFoundException::withId($id->value());
    }

    public function criteriaOf(StructureId $structureId): array
    {
        return $this->entityManager->getRepository(EligibilityCriterion::class)->findBy(['structureId' => $structureId, 'active' => true], ['setAt' => 'ASC', 'id' => 'ASC']);
    }

    public function addCheck(OrganisationCheck $check): void
    {
        $this->entityManager->persist($check);
        $this->entityManager->flush();
    }

    public function checksOf(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(OrganisationCheck::class)->findBy(['organisationId' => $organisationId], ['checkedAt' => 'DESC', 'id' => 'DESC']);
    }

    public function addEvent(OrganisationEvent $event): void
    {
        $this->entityManager->persist($event);
        $this->entityManager->flush();
    }

    public function eventsOf(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(OrganisationEvent::class)->findBy(['organisationId' => $organisationId], ['occurredAt' => 'DESC', 'id' => 'DESC']);
    }
}
