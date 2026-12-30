<?php

declare(strict_types=1);

namespace App\Tests\Api\Account;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Domain\Entity\Account;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\AccountFactory;
use Symfony\Component\BrowserKit\Cookie;

/**
 * A person changes their own password (issue #153).
 */
final class ChangePasswordApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const string NEW = 'un-autre-mot-de-passe';

    public function testThePasswordChangesAndTheOtherSessionsAreClosed(): void
    {
        $client = static::createClient();
        $lea = self::accounts()->create('lea@adess.test');
        self::assertSame(200, self::signIn($client, AccountFactory::PASSWORD));
        $other = $client->getCookieJar()->get('MOCKSESSID') ?? self::fail('No session.');
        self::signIn($client, AccountFactory::PASSWORD);

        $answer = $client->request('POST', '/api/v1/me/password', ['headers' => self::json(), 'json' => ['currentPassword' => AccountFactory::PASSWORD, 'newPassword' => self::NEW]]);
        self::assertResponseStatusCodeSame(200);
        self::assertStringNotContainsString('assword', $answer->getContent());
        $history = $client->request('GET', "/api/v1/accounts/{$lea}/decisions", ['headers' => self::json()])->toArray();
        self::assertResponseStatusCodeSame(200, 'The session that made the change goes on.');
        self::assertSame(['password_changed'], array_map(static fn (mixed $decision): mixed => \is_array($decision) ? $decision['kind'] : null, $history));

        $client->getCookieJar()->clear();
        $client->getCookieJar()->set(new Cookie('MOCKSESSID', $other->getValue()));
        $client->request('GET', '/api/v1/me', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401, 'The other session is closed.');
        self::assertSame(401, self::signIn($client, AccountFactory::PASSWORD));
        self::assertSame(200, self::signIn($client, self::NEW));
    }

    public function testAWrongOrUnchangedPasswordIsRefused(): void
    {
        $client = static::createClient();
        self::signedInAs($client, 'lea@adess.test');

        self::assertSame(422, self::change($client, 'pas-le-bon-mot-de-passe', self::NEW));
        self::assertSame(422, self::change($client, AccountFactory::PASSWORD, AccountFactory::PASSWORD), 'The same password.');
        self::assertSame(422, self::change($client, AccountFactory::PASSWORD, 'court'));
        self::assertSame(422, self::change($client, '', self::NEW));
        $client->request('GET', '/api/v1/me', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200, 'Nothing changed.');
    }

    public function testTheCurrentPasswordCannotBeGuessedFromAnOpenSession(): void
    {
        $client = static::createClient();
        self::signedInAs($client, 'lea@adess.test');

        for ($i = 0; $i < Account::MAX_FAILED_CHECKS; ++$i) {
            self::assertSame(422, self::change($client, 'pas-le-bon-mot-de-passe', self::NEW));
        }
        self::assertSame(429, self::change($client, AccountFactory::PASSWORD, self::NEW));
    }

    public function testItTakesASession(): void
    {
        self::assertSame(401, self::change(static::createClient(), AccountFactory::PASSWORD, self::NEW));
    }

    private static function change(Client $client, string $current, string $new): int
    {
        return $client->request('POST', '/api/v1/me/password', ['headers' => self::json(), 'json' => ['currentPassword' => $current, 'newPassword' => $new]])->getStatusCode();
    }

    private static function signIn(Client $client, string $password): int
    {
        $client->getCookieJar()->clear();

        return $client->request('POST', '/api/v1/auth/login', ['json' => ['username' => 'lea@adess.test', 'password' => $password]])->getStatusCode();
    }
}
