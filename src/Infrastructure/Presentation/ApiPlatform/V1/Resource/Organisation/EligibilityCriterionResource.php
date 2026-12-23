<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation\AddEligibilityCriterionProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation\RetireEligibilityCriterionProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Organisation\ListEligibilityCriteriaProvider;

/**
 * The conditions of the eligibility to ADESS Global Crisis, set by each structure (issue #128).
 */
#[ApiResource(
    shortName: 'EligibilityCriterion',
    operations: [
        new GetCollection(
            uriTemplate: '/structures/{structureId}/eligibility-criteria',
            openapi: new Operation(tags: self::TAGS, summary: 'The eligibility criteria in use in a structure; none by default'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: EligibilityCriterionOutput::class,
            provider: ListEligibilityCriteriaProvider::class,
        ),
        new Post(
            uriTemplate: '/structures/{structureId}/eligibility-criteria',
            openapi: new Operation(tags: self::TAGS, summary: 'Set an eligibility criterion (competent authority)'),
            security: "is_granted('ROLE_USER')",
            input: AddEligibilityCriterionInput::class,
            output: EligibilityCriterionOutput::class,
            read: false,
            processor: AddEligibilityCriterionProcessor::class,
        ),
        new Post(
            uriTemplate: '/eligibility-criteria/{id}/retirement',
            openapi: new Operation(tags: self::TAGS, summary: 'Stop using a criterion; its verifications are kept (competent authority)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: false,
            output: EligibilityCriterionOutput::class,
            read: false,
            processor: RetireEligibilityCriterionProcessor::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class EligibilityCriterionResource
{
    public const array TAGS = ['V1 - Organisations'];
}
