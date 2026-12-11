<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Membership;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Membership\ChangeMembershipProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Membership\ListMyMembershipsProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Membership\ListStructureMembershipsProvider;

/**
 * Memberships, distinct from habilitations (issue #99, LOT 01 step 3).
 */
#[ApiResource(
    shortName: 'Membership',
    operations: [
        new GetCollection(
            uriTemplate: '/structures/{structureId}/memberships',
            openapi: new Operation(tags: MembershipApplicationResource::TAGS, summary: 'The memberships of a structure (its coordinators and administrators, platform administrators)'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: MembershipOutput::class,
            provider: ListStructureMembershipsProvider::class,
        ),
        new GetCollection(
            uriTemplate: '/me/memberships',
            openapi: new Operation(tags: MembershipApplicationResource::TAGS, summary: 'The memberships of the signed-in account'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: MembershipOutput::class,
            provider: ListMyMembershipsProvider::class,
        ),
        new Post(
            uriTemplate: '/memberships/{id}/changes',
            openapi: new Operation(tags: MembershipApplicationResource::TAGS, summary: 'Change the category of a membership, suspend, reinstate or end it (administrators of the structure)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: ChangeMembershipInput::class,
            output: MembershipOutput::class,
            read: false,
            processor: ChangeMembershipProcessor::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class MembershipResource
{
}
