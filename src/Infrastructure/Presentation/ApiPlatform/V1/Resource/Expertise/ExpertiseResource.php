<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Mission\ParticipationOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise\DecideExpertiseRequestProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise\ReviewDeliverableProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise\SubmitDeliverableProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise\SubmitExpertiseRequestProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise\VolunteerForExpertiseProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Expertise\GetExpertiseRequestProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Expertise\ListOrganisationExpertiseProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Expertise\ListStructureExpertiseProvider;

/**
 * Requests for expertise from the organisations to their association (issue #135, LOT 04 § 5). They
 * are answered by a mission of ADESS Connect.
 */
#[ApiResource(
    shortName: 'Expertise',
    operations: [
        new GetCollection(
            uriTemplate: '/organisations/{id}/expertise-requests',
            openapi: new Operation(tags: self::TAGS, summary: 'The requests for expertise of an organisation (representatives)'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: ExpertiseSummaryOutput::class,
            provider: ListOrganisationExpertiseProvider::class,
        ),
        new Post(
            uriTemplate: '/organisations/{id}/expertise-requests',
            openapi: new Operation(tags: self::TAGS, summary: 'Ask the association for expertise, voluntarily and with the minimum (representatives)'),
            security: "is_granted('ROLE_USER')",
            input: SubmitExpertiseRequestInput::class,
            output: ExpertiseOutput::class,
            read: false,
            processor: SubmitExpertiseRequestProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/structures/{id}/expertise-requests',
            openapi: new Operation(tags: self::TAGS, summary: 'The requests for expertise an association received (coordinators)'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: ExpertiseSummaryOutput::class,
            provider: ListStructureExpertiseProvider::class,
        ),
        new Get(
            uriTemplate: '/expertise-requests/{id}',
            openapi: new Operation(tags: self::TAGS, summary: 'One request, as its organisation, the coordination or an assigned expert may see it'),
            security: "is_granted('ROLE_USER')",
            output: ExpertiseOutput::class,
            provider: GetExpertiseRequestProvider::class,
        ),
        new Post(
            uriTemplate: '/expertise-requests/{id}/decision',
            openapi: new Operation(tags: self::TAGS, summary: 'Accept (which publishes a mission), decline or say that no expert is available (coordinators), or withdraw (representatives)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: DecideExpertiseRequestInput::class,
            output: ExpertiseOutput::class,
            read: false,
            processor: DecideExpertiseRequestProcessor::class,
        ),
        new Post(
            uriTemplate: '/expertise-requests/{id}/deliverables',
            openapi: new Operation(tags: self::TAGS, summary: 'Submit a version of the deliverable (assigned experts)'),
            security: "is_granted('ROLE_USER')",
            input: SubmitDeliverableInput::class,
            output: ExpertiseOutput::class,
            read: false,
            processor: SubmitDeliverableProcessor::class,
        ),
        new Post(
            uriTemplate: '/expertise-deliverables/{id}/review',
            openapi: new Operation(tags: self::TAGS, summary: 'Validate a version, which hands it over, or ask for changes (a coordinator who is not its author)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: ReviewDeliverableInput::class,
            output: ExpertiseOutput::class,
            read: false,
            processor: ReviewDeliverableProcessor::class,
        ),
        new Post(
            uriTemplate: '/missions/{id}/expert-applications',
            openapi: new Operation(tags: self::TAGS, summary: 'Volunteer for a mission of expertise, with a declaration of interests (members)'),
            security: "is_granted('ROLE_USER')",
            input: VolunteerForExpertiseInput::class,
            output: ParticipationOutput::class,
            read: false,
            processor: VolunteerForExpertiseProcessor::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class ExpertiseResource
{
    public const array TAGS = ['V1 - Expertise'];
}
