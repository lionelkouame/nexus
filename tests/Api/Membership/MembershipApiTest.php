<?php

declare(strict_types=1);

namespace App\Tests\Api\Membership;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;

/**
 * Membership distinct from the habilitation (issue #99, LOT 01 step 3).
 */
final class MembershipApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    public function testAnAcceptedApplicationCreatesAnActiveVolunteerMembershipManagedByTheStructureAdministrator(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        self::accounts()->create('chef@adess.test', 'Chef France');
        self::habilitations()->grant('chef@adess.test', $france, 'admin');
        $lea = self::signedInAs($client, 'lea@adess.test');
        self::assertSame([], $client->request('GET', '/api/v1/me/memberships', ['headers' => self::json()])->toArray());
        $membership = self::acceptedMember($client, $france);
        self::assertSame(['volunteer', 'active', $lea], [$membership['category'], $membership['status'], $membership['accountId']]);
        $id = $membership['id'];
        self::assertIsString($id);

        $client->request('POST', "/api/v1/memberships/{$id}/changes", ['headers' => self::json(), 'json' => ['category' => 'expert_volunteer']]);
        self::assertResponseStatusCodeSame(403, 'Nobody makes themselves an expert volunteer.');

        $client->loginUser(self::accounts()->securityUser('chef@adess.test'));
        $listed = $client->request('GET', "/api/v1/structures/{$france}/memberships", ['headers' => self::json()])->toArray();
        self::assertCount(2, $listed);
        $changed = $client->request('POST', "/api/v1/memberships/{$id}/changes", ['headers' => self::json(), 'json' => ['category' => 'expert_volunteer']])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('expert_volunteer', $changed['category']);
        $client->request('POST', "/api/v1/memberships/{$id}/changes", ['headers' => self::json(), 'json' => ['status' => 'suspended']]);
        self::assertResponseStatusCodeSame(200);
        $client->request('POST', "/api/v1/memberships/{$id}/changes", ['headers' => self::json(), 'json' => ['status' => 'suspended']]);
        self::assertResponseStatusCodeSame(422, 'Already suspended.');
        $client->request('POST', "/api/v1/memberships/{$id}/changes", ['headers' => self::json(), 'json' => ['category' => 'pilot']]);
        self::assertResponseStatusCodeSame(422);
        $client->request('POST', "/api/v1/memberships/{$id}/changes", ['headers' => self::json(), 'json' => []]);
        self::assertResponseStatusCodeSame(422);
        $client->request('POST', '/api/v1/memberships/0198a3a0-0000-7000-8000-000000000000/changes', ['headers' => self::json(), 'json' => ['status' => 'ended']]);
        self::assertResponseStatusCodeSame(404);

        $history = $client->request('GET', "/api/v1/structures/{$france}/decisions", ['headers' => self::json()])->toArray();
        $kinds = array_map(static fn (mixed $decision): mixed => \is_array($decision) ? $decision['kind'] : null, $history);
        self::assertContains('membership_category_changed', $kinds);
        self::assertContains('membership_suspended', $kinds);
    }

    public function testOnlyAnActiveMembershipOpensTheStructureAndTheMembersLevel(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        self::accounts()->create('chef@adess.test');
        self::habilitations()->grant('chef@adess.test', $france, 'admin');
        self::signedInAs($client, 'lea@adess.test');
        $id = self::acceptedMember($client, $france)['id'];
        self::assertIsString($id);
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200);

        $client->loginUser(self::accounts()->securityUser('chef@adess.test'));
        $client->request('POST', "/api/v1/memberships/{$id}/changes", ['headers' => self::json(), 'json' => ['status' => 'suspended']]);
        $client->loginUser(self::accounts()->securityUser('lea@adess.test'));
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'A suspended membership withdraws the access.');
        $mine = $client->request('GET', '/api/v1/me/memberships', ['headers' => self::json()])->toArray();
        self::assertIsArray($mine[0] ?? null);
        self::assertSame('suspended', $mine[0]['status']);

        $client->loginUser(self::accounts()->securityUser('chef@adess.test'));
        $client->request('POST', "/api/v1/memberships/{$id}/changes", ['headers' => self::json(), 'json' => ['status' => 'active']]);
        $client->loginUser(self::accounts()->securityUser('lea@adess.test'));
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'Reinstated, nothing was erased.');
    }

    public function testTheRegisterOfMembersIsNotPublic(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        $client->request('GET', "/api/v1/structures/{$france}/memberships", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);
        self::signedInAs($client, 'lea@adess.test');
        self::habilitations()->grant('lea@adess.test', $france, 'member');
        $client->request('GET', "/api/v1/structures/{$france}/memberships", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/api/v1/structures/0198a3a0-0000-7000-8000-000000000000/memberships', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(404);
        self::signedInAs($client, 'admin@adess.test', platformAdmin: true);
        self::assertCount(1, $client->request('GET', "/api/v1/structures/{$france}/memberships", ['headers' => self::json()])->toArray(), 'An administrative register, open to platform administrators.');
    }

    /**
     * The signed-in account applies, the administrator chef@adess.test accepts; back to the applicant.
     *
     * @return array<mixed> the membership
     */
    private static function acceptedMember(Client $client, string $structureId): array
    {
        $applicant = self::accounts()->securityUser('lea@adess.test');
        $applicationId = $client->request('POST', "/api/v1/structures/{$structureId}/applications", ['headers' => self::json(), 'json' => ['motivation' => 'Je souhaite aider.']])->toArray()['id'];
        self::assertIsString($applicationId);
        $client->loginUser(self::accounts()->securityUser('chef@adess.test'));
        $client->request('POST', "/api/v1/applications/{$applicationId}/decision", ['headers' => self::json(), 'json' => ['decision' => 'accept']]);
        self::assertResponseStatusCodeSame(200);
        $client->loginUser($applicant);
        $memberships = $client->request('GET', '/api/v1/me/memberships', ['headers' => self::json()])->toArray();
        self::assertCount(1, $memberships);
        self::assertIsArray($memberships[0]);

        return $memberships[0];
    }
}
