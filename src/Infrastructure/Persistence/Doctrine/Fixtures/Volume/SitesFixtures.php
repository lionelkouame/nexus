<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Application\UseCase\Publication\CreateBlogCategory\CreateBlogCategoryRequest;
use App\Application\UseCase\Publication\CreateBlogCategory\CreateBlogCategoryUseCase;
use App\Application\UseCase\Publication\EditPublication\EditPublicationRequest;
use App\Application\UseCase\Publication\EditPublication\EditPublicationUseCase;
use App\Application\UseCase\Publication\ListBlogCategories\ListBlogCategoriesRequest;
use App\Application\UseCase\Publication\ListBlogCategories\ListBlogCategoriesUseCase;
use App\Application\UseCase\Publication\MovePublication\MovePublicationRequest;
use App\Application\UseCase\Publication\MovePublication\MovePublicationUseCase;
use App\Application\UseCase\Publication\PublishPublication\PublishPublicationRequest;
use App\Application\UseCase\Publication\PublishPublication\PublishPublicationUseCase;
use App\Application\UseCase\Publication\RestorePublicationRevision\RestorePublicationRevisionRequest;
use App\Application\UseCase\Publication\RestorePublicationRevision\RestorePublicationRevisionUseCase;
use App\Application\UseCase\Publication\TranslatePublication\TranslatePublicationRequest;
use App\Application\UseCase\Publication\TranslatePublication\TranslatePublicationUseCase;
use App\Application\UseCase\Publication\WritePublication\WritePublicationRequest;
use App\Application\UseCase\Publication\WritePublication\WritePublicationUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoClock;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoIllustrations;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Volume data, public sites: a year of articles for each structure, in its languages, illustrated,
 * tagged and in every state of the editorial workflow. The French blog fills several pages.
 */
final class SitesFixtures extends Fixture implements DependentFixtureInterface
{
    private const array ILLUSTRATIONS = [
        'benevole' => 'Des bénévoles accueillent une personne autour d\'une table', 'canicule' => 'Un soleil brûlant au-dessus d\'une ville, une personne se rafraîchit', 'collecte' => 'Cartons de vêtements chauds, bonnet et écharpe',
        'enfants' => 'Des enfants repèrent les dangers dans une maison dessinée', 'gestes' => 'Les gestes qui sauvent, dessinés dans l\'ordre', 'guide' => 'Deux mains posées sur un cœur traversé par un tracé',
        'kit' => 'Un sac d\'urgence ouvert : lampe, radio, eau, papiers', 'mains' => 'Deux mains superposées au centre d\'une poitrine', 'monoxyde' => 'Une chaudière, un détecteur qui sonne et une fenêtre ouverte', 'neige' => 'Un quartier sous la neige, maisons éclairées la nuit',
    ];

    public function __construct(
        private readonly Crew $crew,
        private readonly DemoIllustrations $illustrations,
        private readonly ListBlogCategoriesUseCase $listCategories,
        private readonly CreateBlogCategoryUseCase $createCategory,
        private readonly WritePublicationUseCase $write,
        private readonly EditPublicationUseCase $edit,
        private readonly TranslatePublicationUseCase $translate,
        private readonly MovePublicationUseCase $move,
        private readonly PublishPublicationUseCase $publish,
        private readonly RestorePublicationRevisionUseCase $restore,
    ) {}

    public function getDependencies(): array
    {
        return [PeopleFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        try {
            foreach (BlogCatalogue::ARTICLES as $code => $articles) {
                $categories = $this->categories($code);
                $covers = [];
                foreach ($articles as $index => $article) {
                    $manager->clear();
                    $day = -300 + intdiv(292 * $index, \count($articles));
                    DemoClock::travel($day - 4);
                    $covers[$article['image']] ??= $this->illustrations->add($this->crew->coordinator($code), $this->crew->structure($code), $article['image'], self::ILLUSTRATIONS[$article['image']]);
                    $this->article($code, $article, $index, $day, $categories[$article['category']] ?? throw new \LogicException('Unknown demo category.'), $covers[$article['image']]);
                }
            }
        } finally {
            DemoClock::back();
        }
    }

    /**
     * @return array<string, string> slug => identifier
     *
     * @throws DomainException
     */
    private function categories(string $code): array
    {
        DemoClock::travel(-310);
        $structure = $this->crew->structure($code);
        foreach (BlogCatalogue::CATEGORIES[$code] ?? [] as $slug => $names) {
            $this->createCategory->execute(new CreateBlogCategoryRequest($this->crew->admin($code), $structure, $names, $slug));
        }
        $categories = [];
        foreach ($this->listCategories->execute(new ListBlogCategoriesRequest($structure))->readModel->categories as $category) {
            $categories[$category->slug] = $category->id;
        }

        return $categories;
    }

    /**
     * @param array{title: string, category: string, tags: list<string>, image: string, text: string, state?: string, translation?: array{string, string, string}} $article
     *
     * @throws DomainException
     */
    private function article(string $code, array $article, int $index, int $day, string $category, string $cover): void
    {
        $author = $this->crew->coordinator($code, $index);
        $admin = $this->crew->admin($code);
        $state = $article['state'] ?? 'published';
        $excerpt = mb_strimwidth(strtok($article['text'], "\n") ?: $article['title'], 0, 200, '…');
        DemoClock::travel($day - 3, '14:20');
        $id = $this->write->execute(new WritePublicationRequest($author, $this->crew->structure($code), 'fr', $article['title'], $article['text'], metaDescription: mb_strimwidth($excerpt, 0, 155, '…'), categoryId: $category, tags: $article['tags'], excerpt: $excerpt, coverId: $cover))->readModel->id;
        if ('draft' === $state) {
            return;
        }
        if ('revised' === $state || 'restored' === $state) {
            DemoClock::travel($day - 2);
            $this->edit->execute(new EditPublicationRequest($author, $id, $article['title'], $article['text']."\n\nMise à jour : une fiche mémo est disponible à la permanence.", categoryId: $category, tags: $article['tags'], excerpt: $excerpt, coverId: $cover));
        }
        if ('restored' === $state) {
            DemoClock::travel($day - 2, '16:00');
            $this->restore->execute(new RestorePublicationRevisionRequest($author, $id, 1));
        }
        DemoClock::travel($day - 1, '18:00');
        $this->move->execute(new MovePublicationRequest($author, $id, 'submit'));
        $translation = isset($article['translation']) ? $this->translation($author, $id, $article['translation'], $category, $article['tags'], $cover) : null;
        DemoClock::travel($day, '07:30');
        match ($state) {
            'in_review' => null,
            'sent_back' => $this->move->execute(new MovePublicationRequest($admin, $id, 'request_changes')),
            'scheduled_soon', 'scheduled_later' => $this->move->execute(new MovePublicationRequest($admin, $id, 'schedule', new \DateTimeImmutable('scheduled_soon' === $state ? '+3 days 08:00' : '+24 days 08:00')->format(\DATE_ATOM))),
            default => $this->publish->execute(new PublishPublicationRequest($admin, $id)),
        };
        if (null !== $translation) {
            $this->publish->execute(new PublishPublicationRequest($admin, $translation));
        }
        if ('unpublished' === $state) {
            DemoClock::travel($day + 45);
            $this->move->execute(new MovePublicationRequest($admin, $id, 'unpublish'));
        }
    }

    /**
     * @param array{string, string, string} $translation
     * @param list<string>                  $tags
     *
     * @throws DomainException
     */
    private function translation(string $author, string $original, array $translation, string $category, array $tags, string $cover): string
    {
        [$language, $title, $text] = $translation;
        $id = $this->translate->execute(new TranslatePublicationRequest($author, $original, $language, $title))->readModel->id;
        $this->edit->execute(new EditPublicationRequest($author, $id, $title, $text, categoryId: $category, tags: $tags, excerpt: mb_strimwidth(strtok($text, "\n") ?: $title, 0, 200, '…'), coverId: $cover));

        return $id;
    }
}
