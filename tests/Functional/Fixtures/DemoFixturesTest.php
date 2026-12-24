<?php

declare(strict_types=1);

namespace App\Tests\Functional\Fixtures;

use ApiPlatform\Test\ApiTestCase;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The data of the guided path (make fixtures-demo) loads through the use cases and covers each
 * component of the ecosystem.
 */
final class DemoFixturesTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    public function testTheDemoDataCoversEachComponent(): void
    {
        $client = static::createClient();
        $application = new Application(self::$kernel ?? throw new \LogicException('No kernel.'));
        $command = new CommandTester($application->find('doctrine:fixtures:load'));
        $command->execute(['--no-interaction' => true, '--group' => [DemoDirectory::GROUP]], ['interactive' => false]);
        $command->assertCommandIsSuccessful();

        $belgium = $client->request('GET', '/api/v1/sites/ADESS-BE/nl', ['headers' => self::json()])->toArray();
        self::assertIsArray($belgium['publications']);
        self::assertCount(2, $belgium['publications']);
        $dutch = $client->request('GET', '/api/v1/sites/ADESS-BE/nl/articles/koudegolf-de-juiste-reflexen', ['headers' => self::json()])->toArray();
        self::assertSame([['language' => 'fr', 'slug' => 'vague-de-froid-les-bons-reflexes']], array_map(static fn (mixed $translation): array => \is_array($translation) ? ['language' => $translation['language'], 'slug' => $translation['slug']] : [], \is_array($dutch['translations']) ? $dutch['translations'] : []));
        $network = $client->request('GET', '/api/v1/blog?country=BE', ['headers' => self::json()])->toArray();
        self::assertIsArray($network['articles']);
        self::assertCount(4, $network['articles'], 'Every Belgian article, in French and Dutch.');
        $blog = $client->request('GET', '/api/v1/sites/ADESS-FR/fr?category=prevention', ['headers' => self::json()])->toArray();
        self::assertIsArray($blog['publications']);
        self::assertCount(3, $blog['publications']);
        self::assertIsArray($blog['categories']);
        self::assertCount(4, $blog['categories']);
        $search = $client->request('GET', '/api/v1/sites/ADESS-FR/fr?q=defibrillateur', ['headers' => self::json()])->toArray();
        self::assertSame(2, $search['total'], 'The three gestures and the guide mention the defibrillator.');
        $blogTotal = $client->request('GET', '/api/v1/sites/ADESS-FR/fr', ['headers' => self::json()])->toArray()['total'];
        self::assertSame(8, $blogTotal);
        $client->getKernelBrowser()->request('GET', '/site/ADESS-FR/fr/rss.xml');
        self::assertSame($blogTotal, substr_count((string) $client->getKernelBrowser()->getResponse()->getContent(), '<item>'), 'Every published article of the French blog is in its feed.');
        $guide = $client->request('GET', '/api/v1/sites/ADESS-FR/fr/articles/massage-cardiaque-le-guide-pas-a-pas', ['headers' => self::json()])->toArray();
        self::assertIsArray($guide['article']);
        self::assertIsArray($guide['article']['cover']);
        self::assertIsArray($guide['article']['blocks']);
        self::assertSame(['paragraph', 'heading', 'paragraph', 'heading', 'image', 'paragraph', 'heading', 'paragraph', 'quote'], array_column($guide['article']['blocks'], 'type'));
        $articles = $client->request('GET', '/api/v1/knowledge-articles', ['headers' => self::json()])->toArray();
        self::assertCount(2, $articles, 'Anonymous visitors see the validated public article and the published study only.');

        $client->loginUser(self::accounts()->securityUser(DemoDirectory::COORDINATOR));
        $structure = self::getContainer()->get(DemoDirectory::class)->structure('ADESS-FR');
        $studies = $client->request('GET', "/api/v1/structures/{$structure}/studies", ['headers' => self::json()])->toArray();
        self::assertCount(2, $studies);
        $exercises = $client->request('GET', "/api/v1/structures/{$structure}/exercises", ['headers' => self::json()])->toArray();
        self::assertCount(2, $exercises);
        self::assertCount(9, $client->request('GET', "/api/v1/structures/{$structure}/media", ['headers' => self::json()])->toArray(), 'An illustration per illustrated article (winter collection and carbon monoxide included), and the diagram of the guide.');
        $usage = $client->request('GET', "/api/v1/structures/{$structure}/ai-usage", ['headers' => self::json()])->toArray();
        self::assertSame(5000, $usage['monthlyUnits']);
        self::assertCount(2, $client->request('GET', "/api/v1/structures/{$structure}/documents", ['headers' => self::json()])->toArray(), 'The charter and the rules of procedure, fictitious.');
        self::assertCount(1, $client->request('GET', "/api/v1/structures/{$structure}/watched-sources", ['headers' => self::json()])->toArray(), 'A fictitious official source.');

        $client->loginUser(self::accounts()->securityUser(DemoDirectory::STRUCTURE_ADMIN));
        self::assertSame([true, false], array_column($client->request('GET', "/api/v1/structures/{$structure}/organisations", ['headers' => self::json()])->toArray(), 'eligible'), 'Two fictitious organisations, one of them eligible.');

        $client->loginUser(self::accounts()->securityUser(DemoDirectory::REPRESENTATIVE));
        $spaces = $client->request('GET', '/api/v1/me/organisations', ['headers' => self::json()])->toArray();
        self::assertIsArray($spaces[0]);
        self::assertIsString($spaces[0]['organisationId']);
        $plan = $client->request('GET', "/api/v1/organisations/{$spaces[0]['organisationId']}/plan", ['headers' => self::json()])->toArray();
        self::assertIsArray($plan['suggestions']);
        self::assertSame(['accepted', 'received'], array_column($plan['suggestions'], 'status'));
        self::assertIsArray($plan['actions']);
        self::assertCount(1, $plan['actions'], 'One fictitious action, from the accepted suggestion.');

        $client->loginUser(self::accounts()->securityUser(DemoDirectory::VOLUNTEER));
        self::assertNotEmpty($client->request('GET', '/api/v1/me/attestations', ['headers' => self::json()])->toArray());
        self::assertCount(1, $client->request('GET', "/api/v1/structures/{$structure}/documents", ['headers' => self::json()])->toArray(), 'A member sees the charter in force only.');
    }
}
