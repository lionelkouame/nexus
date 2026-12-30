<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Turbo only displays the answer to a form when it is a redirection or an error status (issue #150).
 */
final class FormResponseTest extends WebTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    private const string PAGE = '/fr/mon-espace/double-authentification';

    public function testAPageAnsweredToAFormIsDisplayedByTurbo(): void
    {
        $client = $this->signedIn();
        $this->submit($client, 'text/vnd.turbo-stream.html, text/html, application/xhtml+xml');

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('[data-testid="secret"]', 'The key to add to the application is on the page.');
    }

    public function testAnotherClientKeepsTheOriginalStatus(): void
    {
        $client = $this->signedIn();
        $this->submit($client, 'text/html');

        self::assertResponseStatusCodeSame(200);
        self::assertSelectorExists('[data-testid="secret"]');
    }

    public function testNavigationAndRedirectionsAreUntouched(): void
    {
        $client = $this->signedIn();
        $client->request('GET', self::PAGE, server: ['HTTP_ACCEPT' => 'text/vnd.turbo-stream.html, text/html']);
        self::assertResponseStatusCodeSame(200);

        $form = $client->request('GET', '/fr/mon-espace')->selectButton('Se déconnecter de tous mes appareils')->form();
        $client->submit($form, serverParameters: ['HTTP_ACCEPT' => 'text/vnd.turbo-stream.html, text/html']);
        self::assertResponseRedirects('/fr/connexion');
    }

    private function signedIn(): KernelBrowser
    {
        $client = static::createClient();
        self::accounts()->create('lea@adess.test');
        $client->loginUser(self::accounts()->securityUser('lea@adess.test'));

        return $client;
    }

    private function submit(KernelBrowser $client, string $accept): void
    {
        $form = $client->request('GET', self::PAGE)->selectButton('Activer la double authentification')->form();
        $client->submit($form, serverParameters: ['HTTP_ACCEPT' => $accept]);
    }
}
