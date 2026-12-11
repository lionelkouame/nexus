<?php

declare(strict_types=1);

namespace App\Tests\Api\ExceptionalAccess;

use ApiPlatform\Test\ApiTestCase;
use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;

/**
 * Exceptional access (issue #100): justified, approved beforehand by another platform
 * administrator, limited to a structure, a role and 24 hours, revocable, and traced.
 */
final class ExceptionalAccessApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const string JUSTIFICATION = 'Signalement d\'un contenu illicite à vérifier (ticket 2026-118).';

    public function testAnApprovedAccessOpensTheStructureForItsDurationAndEveryUseIsTraced(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        self::accounts()->create('second@adess.test', 'Second Admin', platformAdmin: true);
        self::accounts()->withSecondFactor('second@adess.test');
        $ada = self::signedInAs($client, 'ada@adess.test', platformAdmin: true);
        self::accounts()->withSecondFactor('ada@adess.test');
        $client->loginUser(self::accounts()->securityUser('ada@adess.test'));

        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'Administering the platform opens no content.');

        $access = $client->request('POST', '/api/v1/exceptional-accesses', ['headers' => self::json(), 'json' => ['structureId' => $france, 'role' => 'member', 'justification' => self::JUSTIFICATION, 'hours' => 2]])->toArray();
        self::assertResponseStatusCodeSame(201);
        self::assertSame(['requested', $ada, 2], [$access['status'], $access['beneficiaryId'], $access['hours']]);
        self::assertIsString($access['id']);
        $id = $access['id'];
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'Nothing opens before the approval.');
        $client->request('POST', "/api/v1/exceptional-accesses/{$id}/decision", ['headers' => self::json(), 'json' => ['approve' => true]]);
        self::assertResponseStatusCodeSame(403, 'Nobody approves their own exceptional access.');

        $client->loginUser(self::accounts()->securityUser('second@adess.test'));
        $approved = $client->request('POST', "/api/v1/exceptional-accesses/{$id}/decision", ['headers' => self::json(), 'json' => ['approve' => true]])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame(['approved', 'Second Admin'], [$approved['status'], $approved['decidedBy']]);
        $client->request('POST', "/api/v1/exceptional-accesses/{$id}/decision", ['headers' => self::json(), 'json' => ['approve' => false]]);
        self::assertResponseStatusCodeSame(422, 'Already decided.');
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'The approver gains nothing.');

        $client->loginUser(self::accounts()->securityUser('ada@adess.test'));
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'The access is in force.');
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        $list = $client->request('GET', '/api/v1/exceptional-accesses', ['headers' => self::json()])->toArray();
        self::assertIsArray($list[0] ?? null);
        self::assertIsArray($list[0]['uses']);
        self::assertCount(1, $list[0]['uses'], 'Uses within a minute are traced once.');
        $history = $client->request('GET', "/api/v1/accounts/{$ada}/decisions", ['headers' => self::json()])->toArray();
        self::assertSame(['exceptional_access_approved', 'exceptional_access_requested'], array_map(static fn (mixed $decision): mixed => \is_array($decision) ? $decision['kind'] : null, $history));

        $revoked = $client->request('POST', "/api/v1/exceptional-accesses/{$id}/revocation", ['headers' => self::json()])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('revoked', $revoked['status']);
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'Revoked early.');
        $client->request('POST', "/api/v1/exceptional-accesses/{$id}/revocation", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testTheAccessEndsByItselfAtItsEndTime(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        $ada = self::accounts()->create('ada@adess.test', platformAdmin: true);
        $second = self::accounts()->create('second@adess.test', platformAdmin: true);
        $repository = static::getContainer()->get(ExceptionalAccessRepositoryInterface::class);
        $access = ExceptionalAccess::request(ExceptionalAccessId::make('0198a3a0-0000-7000-8000-0000000000aa'), AccountId::make($ada), StructureId::make($france), HabilitationRole::Member, new Text(self::JUSTIFICATION), 1, new \DateTimeImmutable('-3 hours'));
        $access->approve(AccountId::make($second), new \DateTimeImmutable('-2 hours'));
        $repository->save($access);

        $client->loginUser(self::accounts()->securityUser('ada@adess.test'));
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403);
        $list = $client->request('GET', '/api/v1/exceptional-accesses', ['headers' => self::json()])->toArray();
        self::assertIsArray($list[0] ?? null);
        self::assertSame('expired', $list[0]['status']);
    }

    public function testInvalidRequestsAreRefused(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        $request = static fn (array $body): array => ['headers' => self::json(), 'json' => $body + ['structureId' => $france, 'role' => 'member', 'justification' => self::JUSTIFICATION, 'hours' => 4]];

        $client->request('GET', '/api/v1/exceptional-accesses', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);
        self::signedInAs($client, 'lea@adess.test');
        $client->request('POST', '/api/v1/exceptional-accesses', $request([]));
        self::assertResponseStatusCodeSame(403, 'Platform administrators only.');
        $client->request('GET', '/api/v1/exceptional-accesses', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403);

        self::signedInAs($client, 'ada@adess.test', platformAdmin: true);
        $client->request('POST', '/api/v1/exceptional-accesses', $request([]));
        self::assertResponseStatusCodeSame(403, 'A second factor is required.');
        self::assertSame('This sensitive action requires an active two-factor authentication.', $client->getResponse()?->toArray(false)['detail'] ?? null);

        self::accounts()->withSecondFactor('ada@adess.test');
        $client->loginUser(self::accounts()->securityUser('ada@adess.test'));
        $client->request('POST', '/api/v1/exceptional-accesses', $request(['hours' => 25]));
        self::assertResponseStatusCodeSame(422, 'At most 24 hours.');
        $client->request('POST', '/api/v1/exceptional-accesses', $request(['role' => 'admin']));
        self::assertResponseStatusCodeSame(422, 'Never the administration of the structure.');
        $client->request('POST', '/api/v1/exceptional-accesses', $request(['justification' => 'Parce que.']));
        self::assertResponseStatusCodeSame(422, 'A real justification.');
        $client->request('POST', '/api/v1/exceptional-accesses', $request(['structureId' => '0198a3a0-0000-7000-8000-000000000000']));
        self::assertResponseStatusCodeSame(404);
        $client->request('POST', '/api/v1/exceptional-accesses/0198a3a0-0000-7000-8000-000000000000/decision', ['headers' => self::json(), 'json' => ['approve' => true]]);
        self::assertResponseStatusCodeSame(404);
        $client->request('POST', '/api/v1/exceptional-accesses/not-an-id/revocation', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(404);
    }
}
