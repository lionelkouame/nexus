<?php

declare(strict_types=1);

namespace App\Tests\Api\ExceptionalAccess;

use ApiPlatform\Test\ApiTestCase;
use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;

/**
 * Exceptional access (issues #100 and #120): justified, approved beforehand by the competent
 * authority of the structure (never by the person who asked, nor by a technical administrator
 * through their role alone), limited to a structure, a role and 24 hours, revocable, and traced.
 */
final class ExceptionalAccessApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const string JUSTIFICATION = 'Signalement d\'un contenu illicite à vérifier (ticket 2026-118).';

    public function testAnAccessApprovedByThePresidentOpensTheStructureForItsDurationAndEveryUseIsTraced(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        self::accounts()->create('second@adess.test', 'Second Admin', platformAdmin: true);
        self::accounts()->withSecondFactor('second@adess.test');
        $this->president('paule@adess.test', $france);
        $ada = self::signedInAs($client, 'ada@adess.test', platformAdmin: true);
        self::accounts()->withSecondFactor('ada@adess.test');
        $client->loginUser(self::accounts()->securityUser('ada@adess.test'));

        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'Administering the platform opens no content.');

        $access = $client->request('POST', '/api/v1/exceptional-accesses', ['headers' => self::json(), 'json' => ['structureId' => $france, 'role' => 'member', 'justification' => self::JUSTIFICATION, 'hours' => 2]])->toArray();
        self::assertResponseStatusCodeSame(201);
        self::assertSame(['requested', $ada, 2, true], [$access['status'], $access['beneficiaryId'], $access['hours'], $access['authorityAvailable']]);
        self::assertIsString($access['id']);
        $id = $access['id'];

        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'Nothing opens before the approval.');
        $client->request('POST', "/api/v1/exceptional-accesses/{$id}/decision", ['headers' => self::json(), 'json' => ['approve' => true]]);
        self::assertResponseStatusCodeSame(403, 'Nobody approves their own exceptional access.');

        $client->loginUser(self::accounts()->securityUser('second@adess.test'));
        $client->request('POST', "/api/v1/exceptional-accesses/{$id}/decision", ['headers' => self::json(), 'json' => ['approve' => true]]);
        self::assertResponseStatusCodeSame(403, 'Another technical administrator does not approve through their role alone.');

        $client->loginUser(self::accounts()->securityUser('paule@adess.test'));
        $approved = $client->request('POST', "/api/v1/exceptional-accesses/{$id}/decision", ['headers' => self::json(), 'json' => ['approve' => true]])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame(['approved', 'Paule Présidente', 'mandate:president'], [$approved['status'], $approved['decidedBy'], $approved['decidedAs']]);
        $client->request('POST', "/api/v1/exceptional-accesses/{$id}/decision", ['headers' => self::json(), 'json' => ['approve' => false]]);
        self::assertResponseStatusCodeSame(422, 'Already decided.');
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'The approver gains nothing.');
        self::assertCount(1, $client->request('GET', '/api/v1/exceptional-accesses', ['headers' => self::json()])->toArray(), 'The authority reads the accesses of its structure.');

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

    public function testOnlyTheAuthorityOfTheStructureConcernedDecidesByMandateOrExpressDelegation(): void
    {
        $client = static::createClient();
        $network = self::network();
        $france = $network['france'];
        self::signedInAs($client, 'ada@adess.test', platformAdmin: true);
        self::accounts()->withSecondFactor('ada@adess.test');
        $client->loginUser(self::accounts()->securityUser('ada@adess.test'));
        $request = ['headers' => self::json(), 'json' => ['structureId' => $france, 'role' => 'member', 'justification' => self::JUSTIFICATION, 'hours' => 1]];

        $suspended = $client->request('POST', '/api/v1/exceptional-accesses', $request)->toArray();
        self::assertResponseStatusCodeSame(201);
        self::assertFalse($suspended['authorityAvailable'], 'Without a competent authority, the request stays suspended.');
        self::assertIsString($suspended['id']);
        $first = $suspended['id'];

        $mandate = $this->president('paule@adess.test', $france);
        $this->president('bruno@adess.test', $network['belgium']);
        foreach (['chloe@adess.test', 'remi@adess.test', 'marc@adess.test'] as $email) {
            self::accounts()->create($email, 'Membre '.$email);
            self::accounts()->withSecondFactor($email);
        }
        self::habilitations()->grant('marc@adess.test', $france, 'admin');
        self::mandates()->delegate($mandate, 'chloe@adess.test', 'approve_exceptional_access');
        self::mandates()->delegate($mandate, 'remi@adess.test', 'authorise_ai');
        $decide = static fn (string $id, bool $approve = true): array => ['headers' => self::json(), 'json' => ['approve' => $approve]];

        foreach (['bruno@adess.test' => 'The president of another structure', 'remi@adess.test' => 'The delegate of another power', 'marc@adess.test' => 'The administrator of the structure'] as $email => $who) {
            $client->loginUser(self::accounts()->securityUser($email));
            $client->request('POST', "/api/v1/exceptional-accesses/{$first}/decision", $decide($first));
            self::assertResponseStatusCodeSame(403, $who.' does not decide.');
        }
        $client->loginUser(self::accounts()->securityUser('marc@adess.test'));
        $client->request('GET', '/api/v1/exceptional-accesses', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403);
        $client->loginUser(self::accounts()->securityUser('bruno@adess.test'));
        self::assertSame([], $client->request('GET', '/api/v1/exceptional-accesses', ['headers' => self::json()])->toArray(), 'An authority reads the accesses of its own structure only.');

        $client->loginUser(self::accounts()->securityUser('chloe@adess.test'));
        $approved = $client->request('POST', "/api/v1/exceptional-accesses/{$first}/decision", $decide($first))->toArray();
        self::assertResponseStatusCodeSame(200, 'An express delegate decides.');
        self::assertIsString($approved['decidedAs']);
        self::assertStringStartsWith('delegation:', $approved['decidedAs']);
        self::assertTrue($approved['authorityAvailable']);

        $client->loginUser(self::accounts()->securityUser('paule@adess.test'));
        $ended = $client->request('POST', "/api/v1/exceptional-accesses/{$first}/revocation", ['headers' => self::json()])->toArray();
        self::assertResponseStatusCodeSame(200, 'The authority ends the access early.');
        self::assertSame('revoked', $ended['status']);

        $client->loginUser(self::accounts()->securityUser('ada@adess.test'));
        $second = $client->request('POST', '/api/v1/exceptional-accesses', $request)->toArray();
        self::assertIsString($second['id']);
        $client->loginUser(self::accounts()->securityUser('paule@adess.test'));
        $rejected = $client->request('POST', "/api/v1/exceptional-accesses/{$second['id']}/decision", $decide($second['id'], false))->toArray();
        self::assertSame(['rejected', 'mandate:president'], [$rejected['status'], $rejected['decidedAs']]);
        $client->loginUser(self::accounts()->securityUser('ada@adess.test'));
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'A rejected request opens nothing.');
    }

    public function testTheAuthorityDecidesWithASecondFactor(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        $ada = self::accounts()->create('ada@adess.test', platformAdmin: true);
        self::accounts()->create('paule@adess.test', 'Paule Présidente');
        self::mandates()->record('paule@adess.test', $france);
        $access = ExceptionalAccess::request(ExceptionalAccessId::make('0198a3a0-0000-7000-8000-0000000000ab'), AccountId::make($ada), StructureId::make($france), HabilitationRole::Member, new Text(self::JUSTIFICATION), 1, new \DateTimeImmutable());
        static::getContainer()->get(ExceptionalAccessRepositoryInterface::class)->save($access);

        $client->loginUser(self::accounts()->securityUser('paule@adess.test'));
        $client->request('POST', '/api/v1/exceptional-accesses/0198a3a0-0000-7000-8000-0000000000ab/decision', ['headers' => self::json(), 'json' => ['approve' => true]]);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('This sensitive action requires an active two-factor authentication.', $client->getResponse()?->toArray(false)['detail'] ?? null);

        foreach (['paule@adess.test' => 'The authority', 'sans@adess.test' => 'A platform administrator'] as $email => $who) {
            if ('sans@adess.test' === $email) {
                self::accounts()->create($email, platformAdmin: true, secondFactor: false);
            }
            $client->loginUser(self::accounts()->securityUser($email));
            $client->request('GET', '/api/v1/exceptional-accesses', ['headers' => self::json()]);
            self::assertResponseStatusCodeSame(403, $who.' does not read the requests without a second factor.');
            self::assertJsonContains(['detail' => 'This sensitive action requires an active two-factor authentication.']);
        }

        $client->loginUser(self::accounts()->securityUser('paule@adess.test'));
        $client->request('POST', '/api/v1/exceptional-accesses/0198a3a0-0000-7000-8000-0000000000ab/revocation', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(422, 'Ending an access only closes a right: it never waits for a second factor. This one is refused because it is not in force.');
    }

    public function testTheAccessEndsByItselfAtItsEndTime(): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        $ada = self::accounts()->create('ada@adess.test', platformAdmin: true);
        $paule = self::accounts()->create('paule@adess.test');
        $repository = static::getContainer()->get(ExceptionalAccessRepositoryInterface::class);
        $access = ExceptionalAccess::request(ExceptionalAccessId::make('0198a3a0-0000-7000-8000-0000000000aa'), AccountId::make($ada), StructureId::make($france), HabilitationRole::Member, new Text(self::JUSTIFICATION), 1, new \DateTimeImmutable('-3 hours'));
        $access->approve(AccountId::make($paule), new Label('mandate:president'), new \DateTimeImmutable('-2 hours'));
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

        self::signedInAs($client, 'ada@adess.test', platformAdmin: true, secondFactor: false);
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

    /**
     * An account with a second factor, president of the structure on a fictitious proof.
     *
     * @return string the mandate id
     */
    private function president(string $email, string $structureId): string
    {
        self::accounts()->create($email, 'paule@adess.test' === $email ? 'Paule Présidente' : 'Membre '.$email);
        self::accounts()->withSecondFactor($email);

        return self::mandates()->record($email, $structureId);
    }
}
