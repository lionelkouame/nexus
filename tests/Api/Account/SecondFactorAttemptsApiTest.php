<?php

declare(strict_types=1);

namespace App\Tests\Api\Account;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Domain\Entity\Account;
use App\Infrastructure\Security\Totp\Rfc6238OneTimePassword;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\AccountFactory;
use PHPUnit\Framework\Attributes\After;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;

/**
 * The code asked after the password cannot be guessed by trying (issue #151).
 */
final class SecondFactorAttemptsApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const string SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    #[After]
    protected function restoreClock(): void
    {
        Clock::set(new NativeClock());
    }

    public function testWrongCodesInARowSuspendTheCheckEvenFromAnotherSession(): void
    {
        $clock = new MockClock('2026-12-30 10:00:00');
        Clock::set($clock);
        $client = static::createClient();
        self::accounts()->create('lea@adess.test', secondFactor: true);

        for ($i = 0; $i < Account::MAX_FAILED_CHECKS; ++$i) {
            self::signIn($client);
            self::give($client, '000000');
            self::assertResponseStatusCodeSame(422);
        }
        self::signIn($client);
        self::give($client, self::code($clock));
        self::assertResponseStatusCodeSame(429, 'The right code is refused too, in a new session.');
        self::give($client, 'AAAAA-BBBBB');
        self::assertResponseStatusCodeSame(429, 'So is a recovery code.');
        $client->request('GET', '/api/v1/me', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);

        $clock->modify('+15 minutes');
        self::give($client, self::code($clock));
        self::assertResponseStatusCodeSame(200);
        $client->request('GET', '/api/v1/me', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200);
    }

    public function testTheDeactivationSharesTheSameLimit(): void
    {
        $client = static::createClient();
        self::signedInAs($client, 'lea@adess.test', secondFactor: true);

        for ($i = 0; $i < Account::MAX_FAILED_CHECKS; ++$i) {
            $client->request('POST', '/api/v1/me/second-factor/deactivation', ['headers' => self::json(), 'json' => ['code' => '000000']]);
            self::assertResponseStatusCodeSame(422);
        }
        $client->request('POST', '/api/v1/me/second-factor/deactivation', ['headers' => self::json(), 'json' => ['code' => 'AAAAA-BBBBB']]);
        self::assertResponseStatusCodeSame(429);
    }

    public function testTheSessionChangesItsIdentifierOnceTheCodeIsGiven(): void
    {
        $client = static::createClient();
        self::accounts()->create('lea@adess.test', secondFactor: true);
        self::signIn($client);
        $before = $client->getCookieJar()->get('MOCKSESSID')?->getValue();
        self::give($client, 'AAAAA-BBBBB');
        self::assertResponseStatusCodeSame(200);

        self::assertNotNull($before);
        self::assertNotSame($before, $client->getCookieJar()->get('MOCKSESSID')?->getValue());
        $client->request('GET', '/api/v1/me', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(200);
    }

    private static function signIn(Client $client): void
    {
        $client->getCookieJar()->clear();
        $client->request('POST', '/api/v1/auth/login', ['json' => ['username' => 'lea@adess.test', 'password' => AccountFactory::PASSWORD]]);
        self::assertResponseIsSuccessful();
    }

    private static function give(Client $client, string $code): void
    {
        $client->request('POST', '/api/v1/auth/second-factor', ['headers' => self::json(), 'json' => ['code' => $code]]);
    }

    private static function code(MockClock $clock): string
    {
        return Rfc6238OneTimePassword::code(Rfc6238OneTimePassword::base32Decode(self::SECRET), intdiv($clock->now()->getTimestamp(), 30));
    }
}
