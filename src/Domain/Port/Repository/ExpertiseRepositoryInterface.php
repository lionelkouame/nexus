<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\ExpertCommitment;
use App\Domain\Entity\ExpertiseDeliverable;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Exception\Expertise\ExpertiseDeliverableNotFoundException;
use App\Domain\Exception\Expertise\ExpertiseRequestNotFoundException;
use App\Domain\ValueObject\Expertise\ExpertiseDeliverableId;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * Requests for expertise, declarations of the volunteers and deliverables (LOT 04, § 5).
 */
interface ExpertiseRepositoryInterface
{
    public function save(ExpertiseRequest $request): void;

    /**
     * @throws ExpertiseRequestNotFoundException
     */
    public function get(ExpertiseRequestId $id): ExpertiseRequest;

    public function findByMission(MissionId $missionId): ?ExpertiseRequest;

    /**
     * @return list<ExpertiseRequest> from the most recent
     */
    public function ofOrganisation(OrganisationId $organisationId): array;

    /**
     * @return list<ExpertiseRequest> from the most recent
     */
    public function ofStructure(StructureId $structureId): array;

    public function addCommitment(ExpertCommitment $commitment): void;

    /**
     * @return list<ExpertCommitment> the last declaration of each volunteer, from the oldest
     */
    public function commitmentsOf(ExpertiseRequestId $requestId): array;

    public function saveDeliverable(ExpertiseDeliverable $deliverable): void;

    /**
     * @throws ExpertiseDeliverableNotFoundException
     */
    public function getDeliverable(ExpertiseDeliverableId $id): ExpertiseDeliverable;

    /**
     * @return list<ExpertiseDeliverable> from the most recent version
     */
    public function deliverablesOf(ExpertiseRequestId $requestId): array;
}
