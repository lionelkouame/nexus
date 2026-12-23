<?php

declare(strict_types=1);

namespace App\Application\UseCase\Mission\ListProjectMissions;

use App\Application\Service\Expertise\ExpertiseMissions;
use App\Application\Service\Project\ProjectAccess;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Mission;
use App\Domain\Exception\Project\ProjectNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\ReadModel\Mission\MissionDetails;
use App\Domain\ReadModel\Mission\ProjectMissions;
use App\Domain\ValueObject\Habilitation\HabilitationRole;

/**
 * The missions of a project, with the reader's participation, for the members of its structure.
 *
 * @implements UseCaseInterface<ListProjectMissionsRequest, ListProjectMissionsResponse>
 */
final readonly class ListProjectMissionsUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private ProjectAccess $projectAccess,
        private MissionRepositoryInterface $missions,
        private ExpertiseMissions $expertise,
    ) {}

    /**
     * @param ListProjectMissionsRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ProjectNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListProjectMissionsResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $project = $this->projectAccess->load($actor, $request->projectId);

        return new ListProjectMissionsResponse(new ProjectMissions(
            $project->id()->value(),
            $this->accessControl->has($actor, $project->structureId(), HabilitationRole::Coordinator),
            array_map(
                fn (Mission $mission): MissionDetails => MissionDetails::of($mission, $this->missions->findParticipation($mission->id(), $actor->id()), $this->expertise->isExpertise($mission), $this->expertise->isOver($mission)),
                $this->missions->ofProject($project->id()),
            ),
        ));
    }
}
