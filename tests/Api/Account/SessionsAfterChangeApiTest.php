<?php

declare(strict_types=1);

namespace App\Tests\Api\Account;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Infrastructure\Security\Totp\Rfc6238OneTimePassword;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\AccountFactory;
use Symfony\Component\BrowserKit\Cookie;

/**
 * A change of the way a person signs in closes their other sessions, not the one they are using
 * (issue #152).
 */
final class SessionsAfterChangeApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    public function testActivatingThenDeactivatingTheSecondFactorClosesTheOtherSessions(): void
    {
        $client = static::createClient();
        $lea = self::accounts()->create('lea@adess.test');
        $other = self::signIn($client);
        $current = self::signIn($client);
        self::assertNotSame($other, $current);

        $secret = $client->request('POST', '/api/v1/me/second-factor/proposal', ['headers' => self::json()])->toArray()['secret'];
        self::assertIsString($secret);
        self::assertSame(200, self::me($client, $other), 'A proposal changes nothing yet.');
        self::resume($client, $current);
        $codes = $client->request('POST', '/api/v1/me/second-factor/activation', ['headers' => self::json(), 'json' => ['code' => Rfc6238OneTimePassword::code(Rfc6238OneTimePassword::base32Decode($secret), intdiv(time(), 30))]])->toArray()['recoveryCodes'];
        self::assertResponseStatusCodeSame(200);
        self::assertIsArray($codes);
        $current = self::session($client);
        self::assertSame(401, self::me($client, $other), 'Opened with the password alone, it does not survive the activation.');
        self::assertSame(200, self::me($client, $current), 'The session that made the change goes on.');

        $other = self::signIn($client);
        $client->request('POST', '/api/v1/auth/second-factor', ['headers' => self::json(), 'json' => ['code' => $codes[0] ?? '']]);
        self::assertResponseStatusCodeSame(200);
        $other = self::session($client);
        self::assertSame(200, self::me($client, $other));
        self::resume($client, $current);
        $client->request('POST', '/api/v1/me/second-factor/deactivation', ['headers' => self::json(), 'json' => ['code' => $codes[1] ?? '']]);
        self::assertResponseStatusCodeSame(200);
        $current = self::session($client);
        self::assertSame(401, self::me($client, $other));
        self::assertSame(200, self::me($client, $current));

        $history = $client->request('GET', "/api/v1/accounts/{$lea}/decisions", ['headers' => self::json()])->toArray();
        self::assertEqualsCanonicalizing(['second_factor_activated', 'second_factor_deactivated'], array_map(static fn (mixed $decision): mixed => \is_array($decision) ? $decision['kind'] : null, $history));
    }

    private static function signIn(Client $client): string
    {
        $client->getCookieJar()->clear();
        $client->request('POST', '/api/v1/auth/login', ['json' => ['username' => 'lea@adess.test', 'password' => AccountFactory::PASSWORD]]);
        self::assertResponseIsSuccessful();

        return self::session($client);
    }

    private static function session(Client $client): string
    {
        return $client->getCookieJar()->get('MOCKSESSID')?->getValue() ?? self::fail('No session.');
    }

    private static function resume(Client $client, string $session): void
    {
        $client->getCookieJar()->clear();
        $client->getCookieJar()->set(new Cookie('MOCKSESSID', $session));
    }

    private static function me(Client $client, string $session): int
    {
        self::resume($client, $session);

        return $client->request('GET', '/api/v1/me', ['headers' => self::json()])->getStatusCode();
    }
}
