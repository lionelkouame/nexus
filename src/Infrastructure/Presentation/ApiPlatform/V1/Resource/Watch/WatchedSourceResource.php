<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Watch\DecideSourceChangeProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Watch\DecideSourceProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Watch\ProposeSourceProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Watch\RecordSourceCheckProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Watch\ReportSourceChangeProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Watch\GetSourceProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Watch\ListStructureSourcesProvider;

/**
 * Official sources followed by the structures, the changes seen in them and the references in use
 * (issue #131, LOT 04 § 3). The platform fetches nothing: people consult the sources.
 */
#[ApiResource(
    shortName: 'WatchedSource',
    operations: [
        new GetCollection(
            uriTemplate: '/structures/{structureId}/watched-sources',
            openapi: new Operation(tags: self::TAGS, summary: 'The official sources a structure follows: authorised for its members, all of them for its coordinators and administrators'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: WatchedSourceOutput::class,
            provider: ListStructureSourcesProvider::class,
        ),
        new Get(
            uriTemplate: '/watched-sources/{id}',
            openapi: new Operation(tags: self::TAGS, summary: 'A watched source: its active reference, or every change and the history for its coordinators and administrators'),
            security: "is_granted('ROLE_USER')",
            output: WatchedSourceOutput::class,
            provider: GetSourceProvider::class,
        ),
        new Post(
            uriTemplate: '/structures/{structureId}/watched-sources',
            openapi: new Operation(tags: self::TAGS, summary: 'Propose an official source to follow (coordinators)'),
            security: "is_granted('ROLE_USER')",
            input: ProposeSourceInput::class,
            output: WatchedSourceOutput::class,
            read: false,
            processor: ProposeSourceProcessor::class,
        ),
        new Post(
            uriTemplate: '/watched-sources/{id}/decision',
            openapi: new Operation(tags: self::TAGS, summary: 'Authorise a proposed source, or withdraw one with its reason (administrators of the structure)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: DecideSourceInput::class,
            output: WatchedSourceOutput::class,
            read: false,
            processor: DecideSourceProcessor::class,
        ),
        new Post(
            uriTemplate: '/watched-sources/{id}/checks',
            openapi: new Operation(tags: self::TAGS, summary: 'Record that the source was consulted: unchanged, or impossible to reach (coordinators)'),
            security: "is_granted('ROLE_USER')",
            input: RecordSourceCheckInput::class,
            output: WatchedSourceOutput::class,
            read: false,
            processor: RecordSourceCheckProcessor::class,
        ),
        new Post(
            uriTemplate: '/watched-sources/{id}/changes',
            openapi: new Operation(tags: self::TAGS, summary: 'Report a change seen in an authorised source, to verify (coordinators)'),
            security: "is_granted('ROLE_USER')",
            input: ReportSourceChangeInput::class,
            output: WatchedSourceOutput::class,
            read: false,
            processor: ReportSourceChangeProcessor::class,
        ),
        new Post(
            uriTemplate: '/source-changes/{id}/decision',
            openapi: new Operation(tags: self::TAGS, summary: 'Validate or reject a change reported by someone else (coordinators); use it as the active reference or withdraw it (administrators of the structure)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: DecideSourceChangeInput::class,
            output: WatchedSourceOutput::class,
            read: false,
            processor: DecideSourceChangeProcessor::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class WatchedSourceResource
{
    public const array TAGS = ['V1 - Watched sources'];
}
