<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\ListStructureExpertise;

use App\Application\Service\Expertise\ExpertisePresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The requests an association received, for its coordinators.
 *
 * @implements UseCaseInterface<ListStructureExpertiseRequest, ListStructureExpertiseResponse>
 */
final readonly class ListStructureExpertiseUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private StructureRepositoryInterface $structures,
        private ExpertiseRepositoryInterface $expertise,
        private ExpertisePresenter $presenter,
        private IdValidatorInterface $idValidator,
    ) {}

    /**
     * @param ListStructureExpertiseRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws OrganisationNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListStructureExpertiseResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $this->accessControl->require($actor, $structure->id(), HabilitationRole::Coordinator);
        $summaries = [];
        foreach ($this->expertise->ofStructure($structure->id()) as $expertise) {
            $summaries[] = $this->presenter->summary($expertise, false);
        }

        return new ListStructureExpertiseResponse($summaries);
    }
}
