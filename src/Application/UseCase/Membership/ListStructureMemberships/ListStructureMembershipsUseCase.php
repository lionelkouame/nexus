<?php

declare(strict_types=1);

namespace App\Application\UseCase\Membership\ListStructureMemberships;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\MembershipPresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\MembershipRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The memberships of a structure, with their category and status: its coordinators and
 * administrators, and platform administrators (an administrative register, not content).
 *
 * @implements UseCaseInterface<ListStructureMembershipsRequest, ListStructureMembershipsResponse>
 */
final readonly class ListStructureMembershipsUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private StructureRepositoryInterface $structures,
        private MembershipRepositoryInterface $memberships,
        private MembershipPresenter $presenter,
        private IdValidatorInterface $idValidator,
    ) {}

    /**
     * @param ListStructureMembershipsRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListStructureMembershipsResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $this->accessControl->requireAdministrativeRight($actor, $structure->id(), HabilitationRole::Coordinator);

        return new ListStructureMembershipsResponse($this->presenter->presentAll($this->memberships->ofStructure($structure->id())));
    }
}
