<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation\DecideOrganisationAccessProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation\DesignateRepresentativeProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation\RequestOrganisationAccessProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Organisation\GetOrganisationSpaceProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Organisation\ListMyOrganisationsProvider;

/**
 * The private spaces of the organisations and the personal accesses to them (issue #128).
 */
#[ApiResource(
    shortName: 'OrganisationSpace',
    operations: [
        new GetCollection(
            uriTemplate: '/me/organisations',
            openapi: new Operation(tags: self::TAGS, summary: 'The accesses to spaces of organisations that I hold or that wait for my acceptance'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: MyOrganisationOutput::class,
            provider: ListMyOrganisationsProvider::class,
        ),
        new Get(
            uriTemplate: '/organisations/{id}/space',
            openapi: new Operation(tags: self::TAGS, summary: 'The private space of an organisation, for the people who hold an access in force'),
            security: "is_granted('ROLE_USER')",
            output: OrganisationSpaceOutput::class,
            provider: GetOrganisationSpaceProvider::class,
        ),
        new Post(
            uriTemplate: '/organisations/{id}/representatives',
            openapi: new Operation(tags: self::TAGS, summary: 'Record the representative designated by the organisation (administrators of the structure)'),
            security: "is_granted('ROLE_USER')",
            input: DesignateRepresentativeInput::class,
            output: OrganisationAccessOutput::class,
            read: false,
            processor: DesignateRepresentativeProcessor::class,
        ),
        new Post(
            uriTemplate: '/organisations/{id}/accesses',
            openapi: new Operation(tags: self::TAGS, summary: 'Ask for the access of one person, until a stated day (representatives)'),
            security: "is_granted('ROLE_USER')",
            input: RequestOrganisationAccessInput::class,
            output: OrganisationAccessOutput::class,
            read: false,
            processor: RequestOrganisationAccessProcessor::class,
        ),
        new Post(
            uriTemplate: '/organisation-accesses/{id}/decision',
            openapi: new Operation(tags: self::TAGS, summary: 'Grant or refuse (administrators), accept (the person), revoke (representative, administrator or the person)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: DecideOrganisationAccessInput::class,
            output: OrganisationAccessOutput::class,
            read: false,
            processor: DecideOrganisationAccessProcessor::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class OrganisationSpaceResource
{
    public const array TAGS = ['V1 - Organisation spaces'];
}
