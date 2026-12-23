<?php

declare(strict_types=1);

namespace App\Tests\Api\Account;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;

/**
 * Two-factor authentication is mandatory for the administrative accounts of the platform and of
 * the structures, and for every privileged access; an ordinary account has no such obligation
 * (issue #121, complement of 14 December 2026, Q4).
 */
final class SecondFactorObligationApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const string REQUIRED = 'This sensitive action requires an active two-factor authentication.';
    private const string MANDATORY = 'An administrative or privileged account keeps its two-factor authentication: the role, mandate or delegation must be given up first.';

    public function testAPlatformAdministratorActsOnlyWithASecondFactor(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        $lea = self::accounts()->create('lea@adess.test', 'Léa', 'pending');
        self::signedInAs($client, 'ada@adess.test', platformAdmin: true, secondFactor: false);

        foreach ([
            ['GET', '/api/v1/accounts', null],
            ['POST', "/api/v1/accounts/{$lea}/review", ['transition' => 'validate']],
            ['GET', "/api/v1/structures/{$france}/habilitations", null],
            ['GET', "/api/v1/accounts/{$lea}/decisions", null],
            ['POST', "/api/v1/accounts/{$lea}/sessions/revoke", null],
        ] as [$method, $url, $body]) {
            $client->request($method, $url, ['headers' => self::json()] + (null === $body ? [] : ['json' => $body]));
            self::assertResponseStatusCodeSame(403, $method.' '.$url);
            self::assertSame(self::REQUIRED, self::detail($client), $method.' '.$url);
        }
        $client->request('GET', '/api/v1/me', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'The ordinary uses of the account stay open, among them the enrolment.');

        self::accounts()->withSecondFactor('ada@adess.test');
        $client->loginUser(self::accounts()->securityUser('ada@adess.test'));
        $client->request('GET', '/api/v1/accounts', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'Once enrolled, the administrator acts.');
        $client->request('POST', '/api/v1/me/second-factor/deactivation', ['headers' => self::json(), 'json' => ['code' => 'AAAAA-BBBBB']]);
        self::assertResponseStatusCodeSame(403, 'An administrative account does not deactivate its second factor.');
        self::assertSame(self::MANDATORY, self::detail($client));
    }

    public function testAStructureAdministratorAdministersOnlyWithASecondFactor(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        self::accounts()->create('lea@adess.test', 'Léa');
        self::signedInAs($client, 'marc@adess.test');
        self::habilitations()->grant('marc@adess.test', $france, 'admin', secondFactor: false);

        $client->request('POST', "/api/v1/structures/{$france}/habilitations", ['headers' => self::json(), 'json' => ['account' => 'lea@adess.test', 'role' => 'member']]);
        self::assertResponseStatusCodeSame(403, 'No role is given without the second factor.');
        self::assertSame(self::REQUIRED, self::detail($client));
        $client->request('GET', "/api/v1/structures/{$france}/habilitations", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'What a coordinator does stays open.');
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'The ordinary uses of the structure stay open.');

        self::accounts()->withSecondFactor('marc@adess.test');
        $client->loginUser(self::accounts()->securityUser('marc@adess.test'));
        $client->request('POST', "/api/v1/structures/{$france}/habilitations", ['headers' => self::json(), 'json' => ['account' => 'lea@adess.test', 'role' => 'member']]);
        self::assertResponseStatusCodeSame(201, 'Once enrolled, the administrator administers.');
        $client->request('POST', '/api/v1/me/second-factor/deactivation', ['headers' => self::json(), 'json' => ['code' => 'AAAAA-BBBBB']]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(self::MANDATORY, self::detail($client));
    }

    public function testAPowerIsExercisedAndKeptOnlyWithASecondFactor(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        self::accounts()->create('chloe@adess.test', 'Chloé');
        self::signedInAs($client, 'paule@adess.test');
        self::mandates()->record('paule@adess.test', $france);
        $delegation = ['delegate' => 'chloe@adess.test', 'power' => 'authorise_ai', 'object' => 'Autorisations IA du pôle études', 'reference' => 'Décision fictive 2026-12', 'startsOn' => (new \DateTimeImmutable())->format('Y-m-d'), 'endsOn' => (new \DateTimeImmutable('+10 days'))->format('Y-m-d')];

        $client->request('POST', "/api/v1/structures/{$france}/delegations", ['headers' => self::json(), 'json' => $delegation]);
        self::assertResponseStatusCodeSame(403, 'A power is not exercised without the second factor.');
        self::assertSame(self::REQUIRED, self::detail($client));

        self::accounts()->withSecondFactor('paule@adess.test');
        $client->loginUser(self::accounts()->securityUser('paule@adess.test'));
        $client->request('POST', "/api/v1/structures/{$france}/delegations", ['headers' => self::json(), 'json' => $delegation]);
        self::assertResponseStatusCodeSame(201);
        $client->request('POST', '/api/v1/me/second-factor/deactivation', ['headers' => self::json(), 'json' => ['code' => 'AAAAA-BBBBB']]);
        self::assertResponseStatusCodeSame(403, 'The holder of a power keeps their second factor.');

        self::accounts()->withSecondFactor('chloe@adess.test');
        $client->loginUser(self::accounts()->securityUser('chloe@adess.test'));
        $client->request('POST', '/api/v1/me/second-factor/deactivation', ['headers' => self::json(), 'json' => ['code' => 'AAAAA-BBBBB']]);
        self::assertResponseStatusCodeSame(403, 'So does the person who received a delegation.');
    }

    public function testARecoveryThroughAResetSuspendsThePrivilegesUntilTheNewEnrolment(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        $marc = self::accounts()->create('marc@adess.test', 'Marc');
        self::habilitations()->grant('marc@adess.test', $france, 'admin');
        $bea = self::accounts()->create('bea@adess.test', 'Béa', platformAdmin: true);
        self::signedInAs($client, 'ada@adess.test', platformAdmin: true);

        foreach ([$marc, $bea] as $account) {
            $reset = $client->request('POST', "/api/v1/accounts/{$account}/second-factor/reset", ['headers' => self::json()])->toArray();
            self::assertResponseStatusCodeSame(200, 'A lost device is recovered through another administrator.');
            self::assertFalse($reset['secondFactor']);
        }

        $client->loginUser(self::accounts()->securityUser('marc@adess.test'));
        $client->request('POST', "/api/v1/structures/{$france}/habilitations", ['headers' => self::json(), 'json' => ['account' => 'bea@adess.test', 'role' => 'member']]);
        self::assertResponseStatusCodeSame(403, 'The recovery does not get round the obligation.');
        self::assertSame(self::REQUIRED, self::detail($client));
        $client->loginUser(self::accounts()->securityUser('bea@adess.test'));
        $client->request('GET', '/api/v1/accounts', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame(self::REQUIRED, self::detail($client));
    }

    private static function detail(Client $client): mixed
    {
        return $client->getResponse()?->toArray(false)['detail'] ?? null;
    }

    public function testAnOrdinaryAccountHasNoObligation(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        self::signedInAs($client, 'lea@adess.test');
        self::habilitations()->grant('lea@adess.test', $france, 'coordinator');

        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'A member or a coordinator works without a second factor.');

        self::accounts()->withSecondFactor('lea@adess.test');
        $client->loginUser(self::accounts()->securityUser('lea@adess.test'));
        $client->request('POST', '/api/v1/me/second-factor/deactivation', ['headers' => self::json(), 'json' => ['code' => 'AAAAA-BBBBB']]);
        self::assertResponseStatusCodeSame(200, 'And deactivates the one they chose to set up.');
    }
}
