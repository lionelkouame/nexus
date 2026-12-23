<?php

declare(strict_types=1);

namespace App\Tests\Api\Watch;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;

/**
 * Official source watch (issue #131, LOT 04 § 3). Fictitious sources only.
 *
 * @phpstan-type Change array{id: string, number: int, nature: string, status: string, reference: string, publishedOn: ?string, inForceOn: ?string, appliesOn: ?string, transposedBy: ?string}
 * @phpstan-type Source array{id: string, status: string, lastCheckFailed: bool, lastCheckedAt: ?string, nextCheckOn: ?string, due: bool, active: ?Change, changes: list<Change>, history: list<array{kind: string, changeNumber: ?int, note: ?string}>}
 */
final class WatchedSourceApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const array SOURCE = ['name' => 'Journal fictif', 'publisher' => 'Organisme fictif', 'address' => 'https://source.example/textes', 'territory' => 'France', 'frequency' => 'monthly'];

    public function testAReferenceIsUsedOnlyAfterTwoHumanDecisionsAndANewOneReplacesIt(): void
    {
        $client = static::createClient();
        $france = $this->team();
        $id = $this->authorisedSource($client, $france);

        $first = $this->report($client, $id, ['nature' => 'publication', 'reference' => 'REF-FICTIVE v1', 'summary' => 'Texte fictif.', 'publishedOn' => '2026-01-10', 'inForceOn' => '2026-02-01']);
        self::assertNull($first['active'], 'A reported change is not a reference.');
        self::assertSame(['2026-01-10', '2026-02-01', null, null], [$first['changes'][0]['publishedOn'], $first['changes'][0]['inForceOn'], $first['changes'][0]['appliesOn'], $first['changes'][0]['transposedBy']]);
        $one = $first['changes'][0]['id'];

        $this->post($client, "/api/v1/source-changes/{$one}/decision", ['decision' => 'validate'], 403);
        $this->as($client, 'remi@adess.test');
        self::assertNull($this->post($client, "/api/v1/source-changes/{$one}/decision", ['decision' => 'validate'], 200)['active'], 'Validating the content does not authorise its use.');
        $this->post($client, "/api/v1/source-changes/{$one}/decision", ['decision' => 'activate'], 403);
        $this->as($client, 'marc@adess.test');
        self::assertSame('REF-FICTIVE v1', $this->post($client, "/api/v1/source-changes/{$one}/decision", ['decision' => 'activate'], 200)['active']['reference'] ?? null);

        $this->as($client, 'chloe@adess.test');
        $second = $this->report($client, $id, ['nature' => 'modification', 'reference' => 'REF-FICTIVE v2', 'summary' => 'Texte fictif modifié.']);
        self::assertSame('REF-FICTIVE v1', $second['active']['reference'] ?? null, 'The reference in use does not move.');
        $two = $second['changes'][0]['id'];
        $this->as($client, 'remi@adess.test');
        $this->post($client, "/api/v1/source-changes/{$two}/decision", ['decision' => 'validate'], 200);
        $this->as($client, 'marc@adess.test');
        $replaced = $this->post($client, "/api/v1/source-changes/{$two}/decision", ['decision' => 'activate'], 200);
        self::assertSame(['active', 'replaced'], array_column($replaced['changes'], 'status'));
        self::assertSame(['change_activated', 'change_replaced'], array_column(\array_slice($replaced['history'], 0, 2), 'kind'));
        $this->post($client, "/api/v1/source-changes/{$one}/decision", ['decision' => 'activate'], 422);

        $this->as($client, 'lea@adess.test');
        $read = $this->get($client, "/api/v1/watched-sources/{$id}");
        self::assertSame('REF-FICTIVE v2', $read['active']['reference'] ?? null);
        self::assertCount(1, $read['changes'], 'A member sees the active reference only.');
        self::assertSame([], $read['history']);

        $this->as($client, 'marc@adess.test');
        $this->post($client, "/api/v1/watched-sources/{$id}/decision", ['decision' => 'withdraw'], 422);
        $withdrawn = $this->post($client, "/api/v1/watched-sources/{$id}/decision", ['decision' => 'withdraw', 'reason' => 'Source fictive fermée.'], 200);
        self::assertSame(['withdrawn', null], [$withdrawn['status'], $withdrawn['active']]);
        self::assertSame(['withdrawn', 'replaced'], array_column($withdrawn['changes'], 'status'), 'A withdrawn source gives no reference any more.');
        $this->post($client, "/api/v1/watched-sources/{$id}/decision", ['decision' => 'authorise'], 422);
        $this->as($client, 'lea@adess.test');
        $client->request('GET', "/api/v1/watched-sources/{$id}", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testAnUnreachableSourceIsAFailedCheckAndNotAChange(): void
    {
        $client = static::createClient();
        $id = $this->authorisedSource($client, $this->team());

        $failed = $this->post($client, "/api/v1/watched-sources/{$id}/checks", ['reachable' => false, 'note' => 'Page indisponible.'], 201);
        self::assertSame([true, true, []], [$failed['lastCheckFailed'], $failed['due'], $failed['changes']]);
        self::assertSame(['check_failed', 'Page indisponible.'], [$failed['history'][0]['kind'], $failed['history'][0]['note']]);

        $checked = $this->post($client, "/api/v1/watched-sources/{$id}/checks", ['reachable' => true], 201);
        self::assertSame([false, false, 'checked_unchanged'], [$checked['lastCheckFailed'], $checked['due'], $checked['history'][0]['kind']]);
        self::assertNotNull($checked['nextCheckOn']);
    }

    public function testAProposalAndAFutureTextAreNotReferences(): void
    {
        $client = static::createClient();
        $id = $this->authorisedSource($client, $this->team());
        $changes = [];
        foreach ([['nature' => 'proposal'], ['nature' => 'modification', 'inForceOn' => (new \DateTimeImmutable('+30 days'))->format('Y-m-d')]] as $change) {
            $changes[] = $this->report($client, $id, $change + ['reference' => 'REF-FICTIVE', 'summary' => 'Texte fictif.'])['changes'][0]['id'];
        }
        foreach ($changes as $change) {
            $this->as($client, 'remi@adess.test');
            $this->post($client, "/api/v1/source-changes/{$change}/decision", ['decision' => 'validate'], 200);
            $this->as($client, 'marc@adess.test');
            $this->post($client, "/api/v1/source-changes/{$change}/decision", ['decision' => 'activate'], 422);
        }
    }

    public function testTheWatchOfAStructureIsClosedToTheOthers(): void
    {
        $client = static::createClient();
        $france = $this->team();
        $list = "/api/v1/structures/{$france}/watched-sources";
        $client->request('GET', $list, ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);

        $this->as($client, 'chloe@adess.test');
        $proposed = $this->post($client, $list, self::SOURCE, 201);
        self::assertSame(['proposed', false], [$proposed['status'], $proposed['due']]);
        $id = $proposed['id'];
        $this->post($client, "/api/v1/watched-sources/{$id}/decision", ['decision' => 'authorise'], 403);
        $this->post($client, "/api/v1/watched-sources/{$id}/checks", ['reachable' => true], 422);
        $this->post($client, $list, ['address' => 'http://source.example/'] + self::SOURCE, 422);
        $this->post($client, $list, ['frequency' => 'hourly'] + self::SOURCE, 422);
        $this->post($client, "/api/v1/watched-sources/{$id}/changes", ['nature' => 'modification', 'reference' => 'R', 'summary' => 'S', 'publishedOn' => '2026-02-31'], 422);
        $this->post($client, '/api/v1/source-changes/0198a3a0-0000-7000-8000-000000000000/decision', ['decision' => 'validate'], 404);
        $this->post($client, '/api/v1/structures/0198a3a0-0000-7000-8000-000000000000/watched-sources', self::SOURCE, 404);

        $this->as($client, 'lea@adess.test');
        self::assertSame([], $client->request('GET', $list, ['headers' => self::json()])->toArray(), 'A member does not see a source that is only proposed.');
        $this->post($client, $list, self::SOURCE, 403);

        self::signedInAs($client, 'ada@adess.test', platformAdmin: true);
        $client->request('GET', $list, ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'Administering the platform opens nothing.');
        $client->request('GET', "/api/v1/watched-sources/{$id}", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(404);
        $this->post($client, "/api/v1/watched-sources/{$id}/decision", ['decision' => 'authorise'], 404);
    }

    /**
     * Marc administers ADESS France, Chloé and Rémi coordinate it, Léa is a member.
     */
    private function team(): string
    {
        $france = self::network()['france'];
        foreach (['marc@adess.test' => 'admin', 'chloe@adess.test' => 'coordinator', 'remi@adess.test' => 'coordinator', 'lea@adess.test' => 'member'] as $email => $role) {
            self::accounts()->create($email);
            self::habilitations()->grant($email, $france, $role);
        }

        return $france;
    }

    /**
     * A source proposed by Chloé and authorised by Marc; Chloé stays signed in.
     */
    private function authorisedSource(Client $client, string $france): string
    {
        $this->as($client, 'chloe@adess.test');
        $id = $this->post($client, "/api/v1/structures/{$france}/watched-sources", self::SOURCE, 201)['id'];
        $this->as($client, 'marc@adess.test');
        self::assertTrue($this->post($client, "/api/v1/watched-sources/{$id}/decision", ['decision' => 'authorise'], 200)['due']);
        $this->as($client, 'chloe@adess.test');

        return $id;
    }

    /**
     * @param array<string, string> $change
     *
     * @return Source
     */
    private function report(Client $client, string $id, array $change): array
    {
        return $this->post($client, "/api/v1/watched-sources/{$id}/changes", $change, 201);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return Source
     */
    private function post(Client $client, string $url, array $body, int $status): array
    {
        $response = $client->request('POST', $url, ['headers' => self::json(), 'json' => $body]);
        self::assertResponseStatusCodeSame($status, $url);
        /** @var Source $source */
        $source = $response->toArray(false);

        return $source;
    }

    /**
     * @return Source
     */
    private function get(Client $client, string $url): array
    {
        /** @var Source $source */
        $source = $client->request('GET', $url, ['headers' => self::json()])->toArray();

        return $source;
    }

    private function as(Client $client, string $email): void
    {
        $client->loginUser(self::accounts()->securityUser($email));
    }
}
