<?php

declare(strict_types=1);

namespace App\Tests\Api\Publication;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoImages;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class PublicationMediaApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    public function testCoordinatorsFillTheirStructureMediaLibrary(): void
    {
        $client = static::createClient();
        $network = self::network();
        self::signedInAs($client, 'coord@adess.test');
        self::habilitations()->grant('coord@adess.test', $network['belgium'], 'coordinator');

        $media = self::upload($client, $network['belgium'], 'canicule.png', base64_encode(self::png()), 'Un thermomètre au soleil');
        self::assertResponseStatusCodeSame(201);
        self::assertSame(['Un thermomètre au soleil', 'canicule.png', 'image/png', 64, 32], [$media['alt'], $media['fileName'], $media['type'], $media['width'], $media['height']]);
        self::assertIsString($media['url']);
        self::assertMatchesRegularExpression('#^/media/\d{4}/\d{2}/[0-9a-f-]{36}\.png$#', $media['url']);

        self::upload($client, $network['belgium'], 'notes.txt', base64_encode('Pas une image'), 'Texte');
        self::assertResponseStatusCodeSame(422);
        self::upload($client, $network['belgium'], 'drawing.svg', base64_encode('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'), 'Dessin');
        self::assertResponseStatusCodeSame(422);
        self::upload($client, $network['belgium'], 'broken.png', '%%% not base64 %%%', 'Image');
        self::assertResponseStatusCodeSame(422);
        self::upload($client, $network['belgium'], 'canicule.png', base64_encode(self::png()), '');
        self::assertResponseStatusCodeSame(422);
        self::upload($client, $network['france'], 'canicule.png', base64_encode(self::png()), 'Ailleurs');
        self::assertResponseStatusCodeSame(403);
        self::upload($client, '00000000-0000-7000-8000-000000000000', 'canicule.png', base64_encode(self::png()), 'Nulle part');
        self::assertResponseStatusCodeSame(404);

        $library = $client->request('GET', "/api/v1/structures/{$network['belgium']}/media", ['headers' => self::json()])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame([$media['id']], array_column($library, 'id'));
        $client->request('GET', "/api/v1/structures/{$network['france']}/media", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function photos(): iterable
    {
        yield 'JPEG' => ['photo.jpg'];
        yield 'PNG' => ['photo.png'];
        yield 'WebP' => ['photo.webp'];
        yield 'GIF' => ['animation.gif'];
    }

    #[DataProvider('photos')]
    public function testAnImageIsServedWithoutTheDataItsFileCarried(string $file): void
    {
        $client = static::createClient();
        $network = self::network();
        self::signedInAs($client, 'coord@adess.test');
        self::habilitations()->grant('coord@adess.test', $network['belgium'], 'coordinator');
        $original = (string) file_get_contents(\dirname(__DIR__, 2).'/Fixtures/Media/'.$file);

        $media = self::upload($client, $network['belgium'], $file, base64_encode($original), 'Une photo');
        self::assertResponseStatusCodeSame(201);
        self::assertSame([12, 8], [$media['width'], $media['height']]);
        self::assertIsString($media['url']);
        $served = $client->request('GET', $media['url'])->getContent();
        self::assertStringContainsString('CANARY', $original);
        self::assertStringNotContainsString('CANARY', $served);
        self::assertSame(\strlen($served), $media['bytes'] ?? \strlen($served));

        self::upload($client, $network['belgium'], $file, base64_encode(substr($original, 0, -40)), 'Une photo coupée');
        self::assertResponseStatusCodeSame(422);
    }

    public function testArticlesAreWrittenInBlocksWithACoverAndAnExcerpt(): void
    {
        $client = static::createClient();
        $network = self::network();
        self::signedInAs($client, 'admin@adess.test');
        self::habilitations()->grant('admin@adess.test', $network['belgium'], 'admin');
        self::habilitations()->grant('admin@adess.test', $network['france'], 'admin');
        $image = self::upload($client, $network['belgium'], 'gestes.png', base64_encode(self::png()), 'Les mains au centre de la poitrine')['id'];
        $foreign = self::upload($client, $network['france'], 'autre.png', base64_encode(self::png()), 'Image française')['id'];
        $blocks = [
            ['type' => 'heading', 'text' => 'Alerter', 'level' => 2],
            ['type' => 'paragraph', 'text' => 'Appelez le 112.'],
            ['type' => 'image', 'mediaId' => $image, 'caption' => 'Bras tendus'],
            ['type' => 'quote', 'text' => 'Agir, toujours.', 'author' => 'Une formatrice'],
            ['type' => 'video', 'url' => 'https://vimeo.com/123456789'],
        ];

        $written = self::write($client, $network['belgium'], ['title' => 'Le massage cardiaque', 'blocks' => $blocks, 'excerpt' => 'Trois gestes.', 'coverId' => $image]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Trois gestes.', $written['excerpt']);
        self::assertIsArray($written['cover']);
        self::assertSame($image, $written['cover']['id']);
        self::assertIsArray($written['blocks']);
        self::assertSame(['heading', 'paragraph', 'image', 'quote', 'video'], array_column($written['blocks'], 'type'));
        self::assertIsArray($written['blocks'][2]);
        self::assertIsArray($written['blocks'][4]);
        self::assertIsArray($written['blocks'][2]['image']);
        self::assertSame('Les mains au centre de la poitrine', $written['blocks'][2]['image']['alt']);
        self::assertSame('https://player.vimeo.com/video/123456789', $written['blocks'][4]['embedUrl']);
        self::assertSame("Alerter\n\nAppelez le 112.\n\nBras tendus\n\nAgir, toujours.", $written['body']);

        $id = $written['id'];
        self::assertIsString($id);
        $plain = self::write($client, $network['belgium'], ['title' => 'Texte simple', 'body' => str_repeat('Un texte assez long pour être coupé. ', 10)."\n\nSecond paragraphe."]);
        self::assertIsArray($plain['blocks']);
        self::assertCount(2, $plain['blocks']);
        self::assertIsString($plain['excerpt']);
        self::assertStringEndsWith('…', $plain['excerpt'], 'Without an excerpt, the start of the text is shown.');
        self::assertNull($plain['cover']);

        self::write($client, $network['belgium'], ['title' => 'Image volée', 'blocks' => [['type' => 'image', 'mediaId' => $foreign]]]);
        self::assertResponseStatusCodeSame(404);
        self::write($client, $network['belgium'], ['title' => 'Couverture volée', 'body' => 'Texte', 'coverId' => $foreign]);
        self::assertResponseStatusCodeSame(404);
        self::write($client, $network['belgium'], ['title' => 'Vidéo douteuse', 'blocks' => [['type' => 'video', 'url' => 'https://example.com/v.mp4']]]);
        self::assertResponseStatusCodeSame(422);
        self::write($client, $network['belgium'], ['title' => 'Vide', 'body' => '']);
        self::assertResponseStatusCodeSame(422);

        $client->request('POST', "/api/v1/publications/{$id}/transitions", ['headers' => self::json(), 'json' => ['transition' => 'publish']]);
        $article = $client->request('GET', '/api/v1/sites/ADESS-BE/fr/articles/le-massage-cardiaque', ['headers' => self::json()])->toArray();
        self::assertIsArray($article['article']);
        self::assertIsArray($article['article']['blocks']);
        self::assertCount(5, $article['article']['blocks']);

        $edited = $client->request('PUT', "/api/v1/publications/{$id}", ['headers' => self::json(), 'json' => ['title' => 'Le massage cardiaque', 'blocks' => [['type' => 'paragraph', 'text' => 'Version courte.']]]])->toArray();
        self::assertSame([null, 'Version courte.'], [$edited['cover'], $edited['excerpt']], 'Revising without cover nor excerpt removes them.');
        $restored = $client->request('POST', "/api/v1/publications/{$id}/revisions/1/restore", ['headers' => self::json()])->toArray();
        self::assertIsArray($restored['blocks']);
        self::assertCount(5, $restored['blocks'], 'Versions keep every block.');
    }

    public function testAnUnpublishedImageIsSeenOnlyByTheCoordinatorsOfItsStructure(): void
    {
        $client = static::createClient();
        $network = self::network();
        self::signedInAs($client, 'admin@adess.test');
        self::habilitations()->grant('admin@adess.test', $network['belgium'], 'admin');
        $media = self::upload($client, $network['belgium'], 'brouillon.png', base64_encode(self::png()), 'Image non publiée');
        self::assertIsString($media['url']);
        self::assertIsString($media['id']);

        $client->request('GET', $media['url']);
        self::assertResponseStatusCodeSame(200);
        self::assertResponseHeaderSame('Content-Type', 'image/png');
        self::assertSame(self::png(), $client->getResponse()?->getContent());
        self::assertStringContainsString('no-store', (string) $client->getKernelBrowser()->getResponse()->headers->get('Cache-Control'));

        self::accounts()->create('membre@adess.test');
        self::habilitations()->grant('membre@adess.test', $network['belgium'], 'member');
        self::accounts()->create('voisin@adess.test');
        self::habilitations()->grant('voisin@adess.test', $network['france'], 'coordinator');
        self::accounts()->create('plateforme@adess.test', 'Admin plateforme', 'active', true);
        foreach (['membre@adess.test', 'voisin@adess.test', 'plateforme@adess.test'] as $email) {
            $client->loginUser(self::accounts()->securityUser($email));
            $client->request('GET', $media['url']);
            self::assertResponseStatusCodeSame(404, $email);
        }
        $client->getCookieJar()->clear();
        $client->request('GET', $media['url']);
        self::assertResponseStatusCodeSame(404, 'An anonymous visitor does not see an unpublished image.');
        $client->request('GET', '/uploads/media/'.substr($media['url'], \strlen('/media/')));
        self::assertResponseStatusCodeSame(404, 'The files are no longer under the public directory.');
        $client->request('GET', '/media/2026/12/00000000-0000-7000-8000-000000000000.png');
        self::assertResponseStatusCodeSame(404);

        $client->loginUser(self::accounts()->securityUser('admin@adess.test'));
        $article = self::write($client, $network['belgium'], ['title' => 'Canicule', 'body' => 'Buvez de l\'eau.', 'coverId' => $media['id']]);
        self::assertIsString($article['id']);
        $client->request('POST', "/api/v1/publications/{$article['id']}/transitions", ['headers' => self::json(), 'json' => ['transition' => 'publish']]);
        self::assertResponseIsSuccessful();
        $client->getCookieJar()->clear();
        $client->request('GET', $media['url']);
        self::assertResponseStatusCodeSame(200, 'Once shown by an online article, the image is public.');
        self::assertStringContainsString('public', (string) $client->getKernelBrowser()->getResponse()->headers->get('Cache-Control'));
    }

    /**
     * @return array<mixed>
     */
    private static function upload(Client $client, string $structure, string $fileName, string $base64, string $alt): array
    {
        $response = $client->request('POST', "/api/v1/structures/{$structure}/media", ['headers' => self::json(), 'json' => ['fileName' => $fileName, 'contentBase64' => $base64, 'alt' => $alt]]);

        return $response->getStatusCode() < 300 ? $response->toArray() : [];
    }

    /**
     * @param array<string, mixed> $publication
     *
     * @return array<mixed>
     */
    private static function write(Client $client, string $structure, array $publication): array
    {
        $response = $client->request('POST', "/api/v1/structures/{$structure}/publications", ['headers' => self::json(), 'json' => ['language' => 'fr'] + $publication]);

        return $response->getStatusCode() < 300 ? $response->toArray() : [];
    }

    private static function png(): string
    {
        return DemoImages::png(64, 32, [255, 255, 255], [0, 0, 0], [200, 0, 0]);
    }
}
