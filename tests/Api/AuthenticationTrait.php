<?php

declare(strict_types=1);

namespace App\Tests\Api;

use ApiPlatform\Test\Client;
use App\Tests\Support\AccountFactory;
use App\Tests\Support\HabilitationFactory;
use App\Tests\Support\MandateFactory;
use App\Tests\Support\StructureFactory;

/**
 * Creates accounts and opens a session for API tests.
 */
trait AuthenticationTrait
{
    protected static function accounts(): AccountFactory
    {
        $factory = static::getContainer()->get(AccountFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof AccountFactory);

        return $factory;
    }

    protected static function habilitations(): HabilitationFactory
    {
        $factory = static::getContainer()->get(HabilitationFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof HabilitationFactory);

        return $factory;
    }

    protected static function mandates(): MandateFactory
    {
        $factory = static::getContainer()->get(MandateFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof MandateFactory);

        return $factory;
    }

    /**
     * @return array{international: string, france: string, belgium: string}
     */
    protected static function network(): array
    {
        $factory = static::getContainer()->get(StructureFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof StructureFactory);

        return $factory->network();
    }

    protected static function signedInAs(Client $client, string $email, string $status = 'active', bool $platformAdmin = false, ?bool $secondFactor = null): string
    {
        $id = self::accounts()->create($email, 'Membre '.$email, $status, $platformAdmin, $secondFactor);
        $client->loginUser(self::accounts()->securityUser($email));

        return $id;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function json(): array
    {
        return ['Accept' => 'application/json'];
    }
}
