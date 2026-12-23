<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\ListStructureOrganisations;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Organisation\OrganisationPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\EligibilityCriterion;
use App\Domain\Entity\Organisation;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ReadModel\Organisation\EligibilityCriterionDetails;
use App\Domain\ReadModel\Organisation\OrganisationRecord;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The organisations attached to a structure and its eligibility criteria, for its administrators
 * and for the authority that decides the eligibility.
 *
 * @implements UseCaseInterface<ListStructureOrganisationsRequest, ListStructureOrganisationsResponse>
 */
final readonly class ListStructureOrganisationsUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private StructureRepositoryInterface $structures,
        private OrganisationRepositoryInterface $organisations,
        private OrganisationPresenter $presenter,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ListStructureOrganisationsRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListStructureOrganisationsResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        if (!$this->access->readsRecords($actor, $structure->id())) {
            $this->accessControl->require($actor, $structure->id(), HabilitationRole::Admin);
        }
        $now = $this->clock->now();

        return new ListStructureOrganisationsResponse(
            array_map(fn (Organisation $organisation): OrganisationRecord => $this->presenter->record($actor, $organisation), $this->organisations->ofStructure($structure->id())),
            array_map(static fn (EligibilityCriterion $criterion): EligibilityCriterionDetails => EligibilityCriterionDetails::of($criterion, null, $now), $this->organisations->criteriaOf($structure->id())),
            $this->access->administers($actor, $structure->id()),
            $this->access->decides($actor, $structure->id()),
        );
    }
}
