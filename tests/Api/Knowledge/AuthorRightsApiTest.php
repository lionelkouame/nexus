<?php

declare(strict_types=1);

namespace App\Tests\Api\Knowledge;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Having written an article gives rights on it only to an active member of its structure (issue #156).
 */
final class AuthorRightsApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const array REWRITTEN = ['title' => 'Réécrite', 'content' => 'Nouveau texte', 'level' => 'structure'];

    /**
     * @return iterable<string, array{string}>
     */
    public static function withdrawals(): iterable
    {
        yield 'suspended' => ['suspended'];
        yield 'ended' => ['ended'];
    }

    #[DataProvider('withdrawals')]
    public function testAnAuthorWhoseMembershipIsWithdrawnLosesTheirRightsOnTheirArticles(string $status): void
    {
        $client = static::createClient();
        $france = self::network()['france'];
        self::accounts()->create('chef@adess.test');
        self::habilitations()->grant('chef@adess.test', $france, 'admin');
        self::signedInAs($client, 'lea@adess.test');
        self::habilitations()->grant('lea@adess.test', $france, 'member');
        $draft = self::write($client, $france, 'structure');
        $public = self::write($client, $france, 'public');
        $membership = $client->request('GET', '/api/v1/me/memberships', ['headers' => self::json()])->toArray()[0] ?? null;
        self::assertIsArray($membership);
        self::assertIsString($membership['id']);
        $client->request('GET', "/api/v1/knowledge-articles/{$draft}", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'An active author reads their draft.');

        $client->loginUser(self::accounts()->securityUser('chef@adess.test'));
        foreach (['submit', 'validate'] as $transition) {
            $client->request('POST', "/api/v1/knowledge-articles/{$public}/qualification", ['headers' => self::json(), 'json' => ['transition' => $transition]]);
            self::assertResponseStatusCodeSame(200);
        }
        $client->request('POST', "/api/v1/knowledge-articles/{$public}/use-decisions", ['headers' => self::json(), 'json' => ['decision' => 'authorise_diffusion']]);
        self::assertResponseIsSuccessful();
        $client->request('POST', "/api/v1/memberships/{$membership['id']}/changes", ['headers' => self::json(), 'json' => ['status' => $status]]);
        self::assertResponseStatusCodeSame(200);

        $client->loginUser(self::accounts()->securityUser('lea@adess.test'));
        $client->request('GET', "/api/v1/knowledge-articles/{$draft}", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(404);
        $client->request('PUT', "/api/v1/knowledge-articles/{$draft}", ['headers' => self::json(), 'json' => self::REWRITTEN]);
        self::assertResponseStatusCodeSame(404);
        $client->request('POST', "/api/v1/knowledge-articles/{$draft}/qualification", ['headers' => self::json(), 'json' => ['transition' => 'submit']]);
        self::assertResponseStatusCodeSame(404);

        $read = $client->request('GET', "/api/v1/knowledge-articles/{$public}", ['headers' => self::json()])->toArray();
        self::assertResponseStatusCodeSame(200, 'A public article stays readable by everyone.');
        self::assertSame([], $read['decisions'] ?? [], 'Only the people who manage the article see its decisions.');
        $client->request('PUT', "/api/v1/knowledge-articles/{$public}", ['headers' => self::json(), 'json' => self::REWRITTEN]);
        self::assertResponseStatusCodeSame(403, 'Reading a public article does not allow its former author to rewrite it.');
        $client->request('POST', "/api/v1/knowledge-articles/{$public}/themes", ['headers' => self::json(), 'json' => ['themes' => []]]);
        self::assertResponseStatusCodeSame(403);
        $listed = $client->request('GET', '/api/v1/knowledge-articles', ['headers' => self::json()])->toArray();
        self::assertSame([$public], array_map(static fn (mixed $article): mixed => \is_array($article) ? $article['id'] : null, $listed));
    }

    private static function write(Client $client, string $structureId, string $level): string
    {
        $id = $client->request('POST', '/api/v1/knowledge-articles', ['headers' => self::json(), 'json' => ['structureId' => $structureId, 'title' => 'Fiche '.$level, 'content' => 'Texte', 'level' => $level]])->toArray()['id'];
        self::assertResponseStatusCodeSame(201);
        self::assertIsString($id);

        return $id;
    }
}
