<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation\ChangeOrganisationStatusProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation\DecideEligibilityProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation\RecordEligibilityCheckProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation\RegisterOrganisationProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Organisation\GetOrganisationProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Organisation\ListStructureOrganisationsProvider;

/**
 * Member organisations: their administrative record, held by the association (issue #128).
 */
#[ApiResource(
    shortName: 'Organisation',
    operations: [
        new GetCollection(
            uriTemplate: '/structures/{structureId}/organisations',
            openapi: new Operation(tags: self::TAGS, summary: 'The organisations attached to a structure (its administrators, and the authority that decides the eligibility)'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: OrganisationOutput::class,
            provider: ListStructureOrganisationsProvider::class,
        ),
        new Get(
            uriTemplate: '/organisations/{id}',
            openapi: new Operation(tags: self::TAGS, summary: 'The administrative record of an organisation; its private space is not shown'),
            security: "is_granted('ROLE_USER')",
            output: OrganisationOutput::class,
            provider: GetOrganisationProvider::class,
        ),
        new Post(
            uriTemplate: '/structures/{structureId}/organisations',
            openapi: new Operation(tags: self::TAGS, summary: 'Record an organisation that applies (administrators of the structure)'),
            security: "is_granted('ROLE_USER')",
            input: RegisterOrganisationInput::class,
            output: OrganisationOutput::class,
            read: false,
            processor: RegisterOrganisationProcessor::class,
        ),
        new Post(
            uriTemplate: '/organisations/{id}/status',
            openapi: new Operation(tags: self::TAGS, summary: 'Record its admission from its agreement, suspend, reinstate or end it (administrators of the structure)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: ChangeOrganisationStatusInput::class,
            output: OrganisationOutput::class,
            read: false,
            processor: ChangeOrganisationStatusProcessor::class,
        ),
        new Post(
            uriTemplate: '/organisations/{id}/checks',
            openapi: new Operation(tags: self::TAGS, summary: 'Verify an eligibility criterion, from a proof (administrators of the structure)'),
            security: "is_granted('ROLE_USER')",
            input: RecordEligibilityCheckInput::class,
            output: OrganisationOutput::class,
            read: false,
            processor: RecordEligibilityCheckProcessor::class,
        ),
        new Post(
            uriTemplate: '/organisations/{id}/eligibility',
            openapi: new Operation(tags: self::TAGS, summary: 'Decide the eligibility to ADESS Global Crisis, which stays closed (competent authority)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: DecideEligibilityInput::class,
            output: OrganisationOutput::class,
            read: false,
            processor: DecideEligibilityProcessor::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class OrganisationResource
{
    public const array TAGS = ['V1 - Organisations'];
}
