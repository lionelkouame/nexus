<?php

declare(strict_types=1);

namespace App\Tests\Api\Membership;

use ApiPlatform\Test\ApiTestCase;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class MembershipApplicationApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    public function testAnAdministratorAcceptsAnApplicationAndTheApplicantBecomesMember(): void
    {
        $client = static::createClient();
        $network = self::network();
        self::accounts()->create('chef@adess.test');
        self::habilitations()->grant('chef@adess.test', $network['france'], 'admin');
        self::signedInAs($client, 'lea@adess.test');

        $applied = $client->request('POST', "/api/v1/structures/{$network['france']}/applications", ['headers' => self::json(), 'json' => ['motivation' => 'Je souhaite aider.']])->toArray();
        self::assertResponseStatusCodeSame(201);
        self::assertSame('pending', $applied['status']);
        self::assertIsString($applied['id']);
        $client->request('POST', "/api/v1/structures/{$network['france']}/applications", ['headers' => self::json(), 'json' => ['motivation' => 'Encore.']]);
        self::assertResponseStatusCodeSame(409);
        $client->request('GET', "/api/v1/structures/{$network['france']}/applications", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403);
        $client->request('POST', "/api/v1/applications/{$applied['id']}/decision", ['headers' => self::json(), 'json' => ['decision' => 'accept']]);
        self::assertResponseStatusCodeSame(403);

        $client->loginUser(self::accounts()->securityUser('chef@adess.test'));
        self::assertCount(1, $client->request('GET', "/api/v1/structures/{$network['france']}/applications?status=pending", ['headers' => self::json()])->toArray());
        $decided = $client->request('POST', "/api/v1/applications/{$applied['id']}/decision", ['headers' => self::json(), 'json' => ['decision' => 'accept']])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('accepted', $decided['status']);
        $client->request('POST', "/api/v1/applications/{$applied['id']}/decision", ['headers' => self::json(), 'json' => ['decision' => 'reject']]);
        self::assertResponseStatusCodeSame(422);

        $client->loginUser(self::accounts()->securityUser('lea@adess.test'));
        $client->request('POST', "/api/v1/structures/{$network['france']}/applications", ['headers' => self::json(), 'json' => ['motivation' => 'Encore.']]);
        self::assertResponseStatusCodeSame(409);
    }

    #[DataProvider('withdrawals')]
    public function testAFormerCoordinatorOrAdministratorComesBackAsAMemberOnly(string $status, string $role): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        self::accounts()->create('chef@adess.test');
        self::habilitations()->grant('chef@adess.test', $france, 'admin');
        self::signedInAs($client, 'lea@adess.test');
        self::habilitations()->grant('lea@adess.test', $france, $role);
        $membership = $client->request('GET', '/api/v1/me/memberships', ['headers' => self::json()])->toArray()[0] ?? null;
        self::assertIsArray($membership);
        self::assertIsString($membership['id']);
        $client->loginUser(self::accounts()->securityUser('chef@adess.test'));
        $client->request('POST', "/api/v1/memberships/{$membership['id']}/changes", ['headers' => self::json(), 'json' => ['status' => $status]]);
        self::assertResponseStatusCodeSame(200);

        $client->loginUser(self::accounts()->securityUser('lea@adess.test'));
        $application = $client->request('POST', "/api/v1/structures/{$france}/applications", ['headers' => self::json(), 'json' => ['motivation' => 'Je reviens.']])->toArray()['id'];
        self::assertResponseStatusCodeSame(201);
        self::assertIsString($application);
        $client->loginUser(self::accounts()->securityUser('chef@adess.test'));
        $client->request('POST', "/api/v1/applications/{$application}/decision", ['headers' => self::json(), 'json' => ['decision' => 'accept']]);
        self::assertResponseStatusCodeSame(200);
        $history = $client->request('GET', "/api/v1/structures/{$france}/decisions", ['headers' => self::json()])->toArray();
        $changes = array_values(array_filter($history, static fn (mixed $decision): bool => \is_array($decision) && 'habilitation_changed' === $decision['kind']));
        self::assertCount(1, $changes, 'The change of role is in the history.');
        self::assertSame([$role, 'member'], [$changes[0]['previousValue'] ?? null, $changes[0]['newValue'] ?? null]);

        $client->loginUser(self::accounts()->securityUser('lea@adess.test'));
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'The access of a member is back.');
        $client->request('GET', "/api/v1/structures/{$france}/memberships", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'The former role is not.');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function withdrawals(): iterable
    {
        yield 'ended administrator' => ['ended', 'admin'];
        yield 'ended coordinator' => ['ended', 'coordinator'];
        yield 'suspended administrator' => ['suspended', 'admin'];
    }

    public function testInvalidRequests(): void
    {
        $client = static::createClient();
        $network = self::network();
        $client->request('POST', "/api/v1/structures/{$network['france']}/applications", ['headers' => self::json(), 'json' => ['motivation' => 'x']]);
        self::assertResponseStatusCodeSame(401);

        self::signedInAs($client, 'lea@adess.test');
        $client->request('POST', "/api/v1/structures/{$network['france']}/applications", ['headers' => self::json(), 'json' => ['motivation' => '']]);
        self::assertResponseStatusCodeSame(422);
        $client->request('POST', '/api/v1/structures/0193a5a0-0000-7000-8000-000000000000/applications', ['headers' => self::json(), 'json' => ['motivation' => 'x']]);
        self::assertResponseStatusCodeSame(404);
        $client->request('POST', '/api/v1/applications/0193a5a0-0000-7000-8000-000000000000/decision', ['headers' => self::json(), 'json' => ['decision' => 'accept']]);
        self::assertResponseStatusCodeSame(404);
    }
}
