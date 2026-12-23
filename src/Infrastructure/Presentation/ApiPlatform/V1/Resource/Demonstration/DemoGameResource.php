<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Demonstration\CreateDemoGameProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Demonstration\InviteDemoGuestProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Demonstration\PlayDemoGameProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Demonstration\ResetDemoGameProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Demonstration\RevokeDemoGuestProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Demonstration\GetDemoGameProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Demonstration\ListDemoGamesProvider;

/**
 * The fictitious demonstration of the preparedness tracking (issue #138, LOT 04 § 8). Closed outside an
 * isolated demonstration.
 */
#[ApiResource(
    shortName: 'Demonstration',
    operations: [
        new GetCollection(
            uriTemplate: '/demonstrations',
            openapi: new Operation(tags: self::TAGS, summary: 'The demonstrations I manage or am invited to'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: DemoGameSummaryOutput::class,
            provider: ListDemoGamesProvider::class,
        ),
        new Post(
            uriTemplate: '/structures/{id}/demonstrations',
            openapi: new Operation(tags: self::TAGS, summary: 'Set up a fictitious game (coordinators)'),
            security: "is_granted('ROLE_USER')",
            input: CreateDemoGameInput::class,
            output: DemoBoardOutput::class,
            read: false,
            processor: CreateDemoGameProcessor::class,
        ),
        new Get(
            uriTemplate: '/demonstrations/{id}',
            openapi: new Operation(tags: self::TAGS, summary: 'The board of a game (coordinators and guests)'),
            security: "is_granted('ROLE_USER')",
            output: DemoBoardOutput::class,
            provider: GetDemoGameProvider::class,
        ),
        new Post(
            uriTemplate: '/demonstrations/{id}/moves',
            openapi: new Operation(tags: self::TAGS, summary: 'Take a decision in the game, or move its time forward (coordinators and guests)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: PlayDemoGameInput::class,
            output: DemoBoardOutput::class,
            read: false,
            processor: PlayDemoGameProcessor::class,
        ),
        new Post(
            uriTemplate: '/demonstrations/{id}/reset',
            openapi: new Operation(tags: self::TAGS, summary: 'Put the game back to its first day (coordinators)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: false,
            output: DemoBoardOutput::class,
            read: false,
            processor: ResetDemoGameProcessor::class,
        ),
        new Post(
            uriTemplate: '/demonstrations/{id}/guests',
            openapi: new Operation(tags: self::TAGS, summary: 'Open the game to a named person between two days (coordinators)'),
            security: "is_granted('ROLE_USER')",
            input: InviteDemoGuestInput::class,
            output: DemoBoardOutput::class,
            read: false,
            processor: InviteDemoGuestProcessor::class,
        ),
        new Post(
            uriTemplate: '/demonstration-guests/{id}/revocation',
            openapi: new Operation(tags: self::TAGS, summary: 'Revoke the access of a guest at once (coordinators)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: false,
            output: DemoBoardOutput::class,
            read: false,
            processor: RevokeDemoGuestProcessor::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class DemoGameResource
{
    public const array TAGS = ['V1 - Demonstration'];
}
