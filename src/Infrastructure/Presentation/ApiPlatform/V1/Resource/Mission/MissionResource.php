<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Mission;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Project\ProjectResource;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Mission\ApplyToMissionProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Mission\AssignVolunteerProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Mission\PublishMissionProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Mission\WithdrawFromMissionProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Mission\ListProjectMissionsProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Mission\MissionStaffingProvider;

#[ApiResource(
    shortName: 'Mission',
    operations: [
        new Post(
            uriTemplate: '/projects/{projectId}/missions',
            openapi: new Operation(tags: ProjectResource::TAGS, summary: 'Publish a mission in a project (coordinators)'),
            security: "is_granted('ROLE_USER')",
            input: PublishMissionInput::class,
            output: MissionOutput::class,
            read: false,
            processor: PublishMissionProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/projects/{projectId}/missions',
            openapi: new Operation(tags: ProjectResource::TAGS, summary: 'Missions of a project, with my participation (members of the structure)'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: MissionOutput::class,
            provider: ListProjectMissionsProvider::class,
        ),
        new Get(
            uriTemplate: '/missions/{id}/staffing',
            openapi: new Operation(tags: ProjectResource::TAGS, summary: 'Participants and suggested volunteers holding the verified skill (coordinators)'),
            security: "is_granted('ROLE_USER')",
            output: MissionStaffingOutput::class,
            provider: MissionStaffingProvider::class,
        ),
        new Post(
            uriTemplate: '/missions/{id}/applications',
            openapi: new Operation(tags: ProjectResource::TAGS, summary: 'Apply to a mission (members of the structure)'),
            security: "is_granted('ROLE_USER')",
            input: false,
            output: ParticipationOutput::class,
            read: false,
            deserialize: false,
            processor: ApplyToMissionProcessor::class,
        ),
        new Post(
            uriTemplate: '/missions/{id}/assignments',
            openapi: new Operation(tags: ProjectResource::TAGS, summary: 'Assign a member of the structure to a mission (coordinators)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: AssignVolunteerInput::class,
            output: ParticipationOutput::class,
            read: false,
            processor: AssignVolunteerProcessor::class,
        ),
        new Post(
            uriTemplate: '/missions/{id}/withdrawal',
            openapi: new Operation(tags: ProjectResource::TAGS, summary: 'Withdraw from a mission (a participant), or release a participant (coordinators)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: WithdrawFromMissionInput::class,
            output: ParticipationOutput::class,
            read: false,
            processor: WithdrawFromMissionProcessor::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class MissionResource
{
}
