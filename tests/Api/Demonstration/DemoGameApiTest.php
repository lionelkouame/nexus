<?php

declare(strict_types=1);

namespace App\Tests\Api\Demonstration;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Domain\ValueObject\Activation\Component;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\FakeComponentAccess;
use Doctrine\DBAL\Connection;

/**
 * The fictitious demonstration (issue #138, LOT 04 § 8): it leaves nothing in the real registers.
 *
 * @phpstan-type Body array{id: string, elapsedDays: int, actions: list<array{code: string, progress: string}>, measures: array{doneRate: float|int, verifiedRate: float|int}, allowedMoves: list<string>, history: list<mixed>, manages: bool, guests: list<array{id: string, name: string, status: string}>}
 */
final class DemoGameApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const string UNKNOWN = '0198a3a0-0000-7000-8000-000000000000';

    private string $france;

    protected function tearDown(): void
    {
        FakeComponentAccess::openAll();
        parent::tearDown();
    }

    public function testAGuestPlaysTheStoryAndNothingLeavesTheGame(): void
    {
        $client = $this->open();
        $url = '/api/v1/demonstrations/'.$this->game($client);
        $before = $this->rows();
        $invitation = ['email' => 'gus@adess.test', 'startsOn' => self::day(0), 'endsOn' => self::day(10)];
        $guest = $this->post($client, $url.'/guests', $invitation, 201)['guests'][0];
        self::assertSame(['Gus', 'in_force'], [$guest['name'], $guest['status']]);
        $this->post($client, $url.'/guests', $invitation, 422);
        $this->post($client, $url.'/guests', ['email' => 'personne@adess.test'] + $invitation, 422);
        $this->post($client, $url.'/guests', ['endsOn' => self::day(120)] + $invitation, 422);

        $this->as($client, 'gus');
        $board = $this->get($client, $url);
        self::assertSame([50, 25, false, []], [(int) $board['measures']['doneRate'], (int) $board['measures']['verifiedRate'], $board['manages'], $board['guests']]);
        $this->post($client, $url.'/moves', ['move' => 'reopen_b1'], 422);
        $this->post($client, $url.'/moves', ['move' => 'send_mail'], 422);
        $this->post($client, $url.'/moves', [], 422);
        $this->post($client, $url.'/moves', ['move' => 'ask_help', 'days' => 1], 422);
        $this->post($client, $url.'/moves', ['move' => 'validate_reference'], 200);
        $this->post($client, $url.'/moves', ['days' => 1], 200);
        $played = $this->post($client, $url.'/moves', ['move' => 'reopen_b1'], 200);
        self::assertSame([1, 25, 0], [$played['elapsedDays'], (int) $played['measures']['doneRate'], (int) $played['measures']['verifiedRate']]);
        foreach (['ask_help', 'accept_suggestion', 'postpone_b4'] as $move) {
            $this->post($client, $url.'/moves', ['move' => $move], 200);
        }
        self::assertSame($before, $this->rows(), 'No notification, plan, mission, request nor indicator.');

        // A guest manages nothing, here or elsewhere.
        $this->post($client, $url.'/reset', [], 403);
        $this->post($client, $url.'/guests', $invitation, 403);
        $this->post($client, "/api/v1/demonstration-guests/{$guest['id']}/revocation", [], 403);
        $this->get($client, "/api/v1/structures/{$this->france}/expertise-requests", 403);

        $this->as($client, 'chloe');
        $reset = $this->post($client, $url.'/reset', [], 200);
        self::assertSame([0, [], 1], [$reset['elapsedDays'], $reset['history'], \count($reset['guests'])]);
        self::assertSame('revoked', $this->post($client, "/api/v1/demonstration-guests/{$guest['id']}/revocation", [], 200)['guests'][0]['status']);
        $this->post($client, "/api/v1/demonstration-guests/{$guest['id']}/revocation", [], 422);
        $this->post($client, '/api/v1/demonstration-guests/'.self::UNKNOWN.'/revocation', [], 404);
        $this->as($client, 'gus');
        $this->get($client, $url, 404);
        $this->post($client, $url.'/moves', ['days' => 1], 404);
        self::assertSame([], $client->request('GET', '/api/v1/demonstrations', ['headers' => self::json()])->toArray());
    }

    public function testADemonstrationIsClosedToEveryoneElse(): void
    {
        $client = $this->open();
        $id = $this->game($client);
        self::assertSame([$id], array_column($client->request('GET', '/api/v1/demonstrations', ['headers' => self::json()])->toArray(), 'id'));
        $create = "/api/v1/structures/{$this->france}/demonstrations";
        $this->post($client, $create, ['name' => '', 'referenceOn' => '2027-03-01'], 422);
        $this->post($client, '/api/v1/structures/'.self::UNKNOWN.'/demonstrations', ['name' => 'Jeu', 'referenceOn' => '2027-03-01'], 404);
        $this->as($client, 'lea');
        $this->post($client, $create, ['name' => 'Jeu', 'referenceOn' => '2027-03-01'], 403);
        $this->get($client, "/api/v1/demonstrations/{$id}", 404);

        // Outside an isolated demonstration, it is closed even to those who manage it.
        FakeComponentAccess::close(Component::GlobalCrisis);
        $this->as($client, 'chloe');
        $this->get($client, '/api/v1/demonstrations', 403);
        $this->get($client, "/api/v1/demonstrations/{$id}", 403);
        $this->post($client, $create, ['name' => 'Jeu', 'referenceOn' => '2027-03-01'], 403);
        $client->getCookieJar()->clear();
        $client->request('GET', '/api/v1/demonstrations', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);
    }

    /**
     * Rows of every table but those of the demonstration.
     *
     * @return array<string, int>
     */
    private function rows(): array
    {
        $connection = static::getContainer()->get(Connection::class);
        $rows = [];
        foreach ($connection->fetchFirstColumn("SELECT tablename FROM pg_tables WHERE schemaname = 'public' AND tablename NOT LIKE 'demo\\_%' ORDER BY tablename") as $table) {
            \assert(\is_string($table));
            $count = $connection->fetchOne('SELECT COUNT(*) FROM '.$connection->quoteSingleIdentifier($table));
            $rows[$table] = is_numeric($count) ? (int) $count : -1;
        }
        self::assertArrayHasKey('plan_actions', $rows);

        return $rows;
    }

    private function open(): Client
    {
        $client = static::createClient();
        $this->france = self::network()['france'];
        foreach (['chloe' => 'coordinator', 'lea' => 'member', 'gus' => null] as $name => $role) {
            self::accounts()->create($name.'@adess.test', ucfirst($name));
            if (null !== $role) {
                self::habilitations()->grant($name.'@adess.test', $this->france, $role);
            }
        }

        return $client;
    }

    private function game(Client $client): string
    {
        $this->as($client, 'chloe');

        return $this->post($client, "/api/v1/structures/{$this->france}/demonstrations", ['name' => 'Jeu fictif', 'referenceOn' => '2027-03-01'], 201)['id'];
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return Body
     */
    private function post(Client $client, string $url, array $body, int $status): array
    {
        $response = $client->request('POST', $url, ['headers' => self::json(), 'json' => [] === $body ? new \stdClass() : $body]);
        self::assertResponseStatusCodeSame($status, $url);
        /** @var Body $content */
        $content = $response->toArray(false);

        return $content;
    }

    /**
     * @return Body
     */
    private function get(Client $client, string $url, int $status = 200): array
    {
        $response = $client->request('GET', $url, ['headers' => self::json()]);
        self::assertResponseStatusCodeSame($status, $url);
        /** @var Body $content */
        $content = $response->toArray(false);

        return $content;
    }

    private function as(Client $client, string $name): void
    {
        $client->loginUser(self::accounts()->securityUser($name.'@adess.test'));
    }

    private static function day(int $offset): string
    {
        return new \DateTimeImmutable('today')->modify(\sprintf('%+d days', $offset))->format('Y-m-d');
    }
}
