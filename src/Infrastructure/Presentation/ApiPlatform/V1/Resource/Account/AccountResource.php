<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Account;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Account\ChangePasswordProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Account\RegisterAccountProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Account\ReviewAccountProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Account\RevokeSessionsProcessor;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Account\ListAccountsProvider;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Account\MeProvider;

#[ApiResource(
    shortName: 'Account',
    operations: [
        new Post(
            uriTemplate: '/accounts',
            openapi: new Operation(tags: self::TAGS, summary: 'Register an account (pending until validated)'),
            input: RegisterAccountInput::class,
            output: AccountOutput::class,
            processor: RegisterAccountProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/accounts',
            openapi: new Operation(tags: self::TAGS, summary: 'List accounts, filtered by ?status= and ?search= (platform administrators)'),
            paginationEnabled: false,
            security: "is_granted('ROLE_USER')",
            output: AccountOutput::class,
            provider: ListAccountsProvider::class,
        ),
        new Post(
            uriTemplate: '/accounts/{id}/review',
            openapi: new Operation(tags: self::TAGS, summary: 'Validate, reject, suspend or reinstate an account (platform administrators)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: ReviewAccountInput::class,
            output: AccountOutput::class,
            read: false,
            processor: ReviewAccountProcessor::class,
        ),
        new Post(
            uriTemplate: '/accounts/{id}/sessions/revoke',
            openapi: new Operation(tags: self::TAGS, summary: 'Close every open session of an account (the person themselves or a platform administrator)'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: false,
            output: AccountOutput::class,
            read: false,
            deserialize: false,
            processor: RevokeSessionsProcessor::class,
        ),
        new Post(
            uriTemplate: '/me/password',
            openapi: new Operation(tags: self::TAGS, summary: 'Change my password, with the current one; my other sessions are closed'),
            status: 200,
            security: "is_granted('ROLE_USER')",
            input: ChangePasswordInput::class,
            output: AccountOutput::class,
            read: false,
            processor: ChangePasswordProcessor::class,
        ),
        new Get(
            uriTemplate: '/me',
            openapi: new Operation(tags: self::TAGS, summary: 'The signed-in account'),
            security: "is_granted('ROLE_USER')",
            output: AccountOutput::class,
            provider: MeProvider::class,
        ),
    ],
    routePrefix: '/v1',
)]
final class AccountResource
{
    public const array TAGS = ['V1 - Identity'];
}
