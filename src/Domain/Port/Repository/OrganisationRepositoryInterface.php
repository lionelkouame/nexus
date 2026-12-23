<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\EligibilityCriterion;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\OrganisationCheck;
use App\Domain\Entity\OrganisationEvent;
use App\Domain\Exception\Organisation\EligibilityCriterionNotFoundException;
use App\Domain\Exception\Organisation\OrganisationAccessNotFoundException;
use App\Domain\Exception\Organisation\OrganisationAlreadyExistsException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\EligibilityCriterionId;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * Member organisations, the accesses to their spaces, the eligibility criteria of the structures,
 * their verifications and the history (LOT 01, step 4).
 */
interface OrganisationRepositoryInterface
{
    /**
     * @throws OrganisationAlreadyExistsException when the structure already has this legal identifier
     */
    public function save(Organisation $organisation): void;

    /**
     * @throws OrganisationNotFoundException
     */
    public function get(OrganisationId $id): Organisation;

    /**
     * @return list<Organisation> ordered by name
     */
    public function ofStructure(StructureId $structureId): array;

    /**
     * @return list<Organisation> the admitted ones, in every structure
     */
    public function admitted(): array;

    public function saveAccess(OrganisationAccess $access): void;

    /**
     * @throws OrganisationAccessNotFoundException
     */
    public function getAccess(OrganisationAccessId $id): OrganisationAccess;

    /**
     * @return list<OrganisationAccess> from the most recent number
     */
    public function accessesOf(OrganisationId $organisationId): array;

    /**
     * @return list<OrganisationAccess> of the account in one organisation, or in all of them
     */
    public function accessesOfAccount(AccountId $accountId, ?OrganisationId $organisationId = null): array;

    public function saveCriterion(EligibilityCriterion $criterion): void;

    /**
     * @throws EligibilityCriterionNotFoundException
     */
    public function getCriterion(EligibilityCriterionId $id): EligibilityCriterion;

    /**
     * @return list<EligibilityCriterion> those in use, in the order they were set
     */
    public function criteriaOf(StructureId $structureId): array;

    public function addCheck(OrganisationCheck $check): void;

    /**
     * @return list<OrganisationCheck> from the most recent
     */
    public function checksOf(OrganisationId $organisationId): array;

    public function addEvent(OrganisationEvent $event): void;

    /**
     * @return list<OrganisationEvent> from the most recent
     */
    public function eventsOf(OrganisationId $organisationId): array;
}
