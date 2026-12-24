<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Application\UseCase\Publication\CreateBlogCategory\CreateBlogCategoryRequest;
use App\Application\UseCase\Publication\CreateBlogCategory\CreateBlogCategoryUseCase;
use App\Application\UseCase\Publication\EditPublication\EditPublicationRequest;
use App\Application\UseCase\Publication\EditPublication\EditPublicationUseCase;
use App\Application\UseCase\Publication\MovePublication\MovePublicationRequest;
use App\Application\UseCase\Publication\MovePublication\MovePublicationUseCase;
use App\Application\UseCase\Publication\PublishPublication\PublishPublicationRequest;
use App\Application\UseCase\Publication\PublishPublication\PublishPublicationUseCase;
use App\Application\UseCase\Publication\TranslatePublication\TranslatePublicationRequest;
use App\Application\UseCase\Publication\TranslatePublication\TranslatePublicationUseCase;
use App\Application\UseCase\Publication\WritePublication\WritePublicationRequest;
use App\Application\UseCase\Publication\WritePublication\WritePublicationUseCase;
use App\Domain\Exception\DomainException;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Demo of the awareness blog: categories of the French and Belgian blogs, tagged and illustrated
 * articles (one written in blocks: headings, image, quote), the media library, the editorial
 * workflow (an article in review, a scheduled one, a revised one with its history), and a Belgian
 * article translated from French into Dutch.
 */
final class BlogFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    /**
     * Categories of the French blog: slug => name.
     */
    private const array FRENCH_CATEGORIES = [
        'prevention' => 'Prévention',
        'premiers-secours' => 'Premiers secours',
        'climat' => 'Climat et catastrophes',
        'vie-associative' => 'Vie associative',
    ];

    /**
     * Articles of the French blog: [title, category slug, tags, text, meta description, illustration].
     */
    private const array FRENCH_ARTICLES = [
        ['Les 3 gestes qui sauvent : alerter, masser, défibriller', 'premiers-secours', ['secours', 'arret-cardiaque', 'formation'], "Chaque année en France, 40 000 personnes meurent d'un arrêt cardiaque. Moins d'une victime sur dix survit, faute de témoins formés.\n\nAlerter le 15 ou le 112, masser le thorax au centre de la poitrine, utiliser un défibrillateur dès qu'il arrive : trois gestes simples qui doublent les chances de survie.\n\nNos bénévoles forment gratuitement le public chaque premier samedi du mois.", 'Alerter, masser, défibriller : les trois gestes simples qui doublent les chances de survie face à un arrêt cardiaque.', 'gestes'],
        ['Canicule : protéger les personnes isolées', 'climat', ['canicule', 'solidarite', 'seniors'], "Les épisodes de forte chaleur se multiplient. Les personnes âgées et isolées sont les premières exposées.\n\nBuvez régulièrement, fermez les volets le jour, aérez la nuit et prenez des nouvelles de vos voisins.\n\nNos équipes organisent des appels de convivialité pendant toute la période de vigilance.", 'Forte chaleur : les bons réflexes et la chaîne de solidarité pour protéger les personnes âgées et isolées.', 'canicule'],
        ['Inondations : préparer son kit d\'urgence', 'prevention', ['inondation', 'kit-urgence', 'famille'], "Lampe torche, radio à piles, eau potable pour trois jours, copies des papiers importants, médicaments : un kit prêt à l'emploi fait gagner un temps précieux.\n\nRangez-le en hauteur et vérifiez-le chaque saison.", 'Les éléments essentiels d\'un kit d\'urgence familial pour faire face à une inondation.', 'kit'],
        ['Sensibiliser les enfants aux risques domestiques', 'prevention', ['ecole', 'enfants', 'formation'], "Brûlures, chutes, intoxications : la plupart des accidents de la vie courante des enfants surviennent à la maison.\n\nNos ateliers en classe apprennent aux élèves de 6 à 10 ans à reconnaître les dangers et à appeler les secours.", 'Nos ateliers en classe apprennent aux enfants à repérer les dangers de la maison et à alerter les secours.', 'enfants'],
        ['Devenir bénévole : une soirée d\'accueil chaque mois', 'vie-associative', ['benevolat', 'engagement'], "Vous avez quelques heures par mois ? Rejoignez nos équipes de sensibilisation.\n\nChaque premier mardi, nous présentons nos missions, nos formations et le parcours du bénévole.", 'Rejoignez les équipes de sensibilisation : présentation des missions chaque premier mardi du mois.', 'benevole'],
    ];

    public function __construct(
        private readonly DemoDirectory $directory,
        private readonly CreateBlogCategoryUseCase $createCategory,
        private readonly WritePublicationUseCase $writePublication,
        private readonly PublishPublicationUseCase $publishPublication,
        private readonly MovePublicationUseCase $movePublication,
        private readonly EditPublicationUseCase $editPublication,
        private readonly DemoIllustrations $illustrations,
        private readonly TranslatePublicationUseCase $translatePublication,
    ) {}

    public static function getGroups(): array
    {
        return [DemoDirectory::GROUP];
    }

    public function getDependencies(): array
    {
        return [NetworkFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        $france = $this->directory->structure('ADESS-FR');
        $admin = $this->directory->account(DemoDirectory::STRUCTURE_ADMIN);
        $coordinator = $this->directory->account(DemoDirectory::COORDINATOR);
        $categories = [];
        foreach (self::FRENCH_CATEGORIES as $slug => $name) {
            $categories[$slug] = $this->createCategory->execute(new CreateBlogCategoryRequest($admin, $france, ['fr' => $name], $slug))->readModel->id;
        }
        foreach (self::FRENCH_ARTICLES as [$title, $category, $tags, $text, $description, $illustration]) {
            $cover = $this->illustrations->add($coordinator, $france, $illustration, $title);
            $id = $this->writePublication->execute(new WritePublicationRequest($coordinator, $france, 'fr', $title, $text, metaDescription: $description, categoryId: $categories[$category], tags: $tags, coverId: $cover))->readModel->id;
            $this->publishPublication->execute(new PublishPublicationRequest($admin, $id));
        }

        $this->guide($france, $coordinator, $admin, $categories);
        $this->workflow($france, $coordinator, $admin, $categories);

        $belgium = $this->directory->structure('ADESS-BE');
        $belgianAdmin = $this->directory->account(DemoDirectory::BELGIAN_ADMIN);
        $prevention = $this->createCategory->execute(new CreateBlogCategoryRequest($belgianAdmin, $belgium, ['fr' => 'Prévention', 'nl' => 'Preventie'], 'prevention'))->readModel->id;
        $this->translated($belgium, $belgianAdmin, $belgianAdmin, $prevention);
    }

    /**
     * A Belgian article written in French, translated into Dutch, both online.
     *
     * @throws DomainException
     */
    private function translated(string $belgium, string $coordinator, string $admin, string $category): void
    {
        $cover = $this->illustrations->add($coordinator, $belgium, 'neige', 'Un quartier sous la neige, maisons éclairées la nuit');
        $french = $this->writePublication->execute(new WritePublicationRequest($coordinator, $belgium, 'fr', 'Vague de froid : les bons réflexes', "Chauffez sans surchauffer, aérez chaque jour et ne bouchez jamais les ventilations.\n\nSi vous croisez une personne à la rue, appelez le 112 ou le numéro d'urgence sociale.", categoryId: $category, tags: ['hiver', 'solidarite'], coverId: $cover))->readModel->id;
        $dutch = $this->translatePublication->execute(new TranslatePublicationRequest($coordinator, $french, 'nl', 'Koudegolf: de juiste reflexen'))->readModel->id;
        $this->editPublication->execute(new EditPublicationRequest($coordinator, $dutch, 'Koudegolf: de juiste reflexen', "Verwarm zonder te oververhitten, verlucht elke dag en stop nooit de ventilatieopeningen af.\n\nZie je iemand op straat? Bel 112 of het sociale noodnummer.", categoryId: $category, tags: ['hiver', 'solidarite'], coverId: $cover));
        $this->publishPublication->execute(new PublishPublicationRequest($admin, $french));
        $this->publishPublication->execute(new PublishPublicationRequest($admin, $dutch));
    }

    /**
     * An article written in blocks, with an excerpt, a cover and an image in its content.
     *
     * @param array<string, string> $categories
     *
     * @throws DomainException
     */
    private function guide(string $france, string $coordinator, string $admin, array $categories): void
    {
        $cover = $this->illustrations->add($coordinator, $france, 'guide', 'Deux mains posées sur un cœur traversé par un tracé cardiaque');
        $diagram = $this->illustrations->add($coordinator, $france, 'mains', 'Position des mains au centre de la poitrine : enfoncer de 5 à 6 cm, 100 à 120 fois par minute');
        $id = $this->writePublication->execute(new WritePublicationRequest(
            $coordinator,
            $france,
            'fr',
            'Massage cardiaque : le guide pas à pas',
            '',
            categoryId: $categories['premiers-secours'],
            tags: ['secours', 'arret-cardiaque'],
            blocks: [
                ['type' => 'paragraph', 'text' => "Face à une personne inconsciente qui ne respire pas, chaque minute sans massage fait perdre 10 % de chances de survie. Voici les gestes, dans l'ordre."],
                ['type' => 'heading', 'text' => '1. Alerter', 'level' => 2],
                ['type' => 'paragraph', 'text' => "Appelez le 15 ou le 112, mettez le haut-parleur et demandez qu'on aille chercher un défibrillateur."],
                ['type' => 'heading', 'text' => '2. Masser', 'level' => 2],
                ['type' => 'image', 'mediaId' => $diagram, 'caption' => 'Les mains l\'une sur l\'autre, au centre de la poitrine, bras tendus.'],
                ['type' => 'paragraph', 'text' => 'Enfoncez la poitrine de 5 à 6 cm, à un rythme de 100 à 120 compressions par minute, sans vous arrêter.'],
                ['type' => 'heading', 'text' => '3. Défibriller', 'level' => 2],
                ['type' => 'paragraph', 'text' => "Allumez le défibrillateur et suivez ses instructions vocales : il ne délivre un choc que s'il est nécessaire."],
                ['type' => 'quote', 'text' => "Le plus grand risque, c'est de ne rien faire.", 'author' => 'Une formatrice ADESS'],
            ],
            excerpt: 'Alerter, masser, défibriller : les gestes à faire, dans l\'ordre, face à un arrêt cardiaque.',
            coverId: $cover,
        ))->readModel->id;
        $this->publishPublication->execute(new PublishPublicationRequest($admin, $id));
    }

    /**
     * @param array<string, string> $categories
     *
     * @throws DomainException
     */
    private function workflow(string $france, string $coordinator, string $admin, array $categories): void
    {
        $review = $this->writePublication->execute(new WritePublicationRequest($coordinator, $france, 'fr', 'Tempêtes : sécuriser son logement', "Rentrez le mobilier de jardin, fermez les volets et évitez les déplacements pendant l'alerte.", categoryId: $categories['climat'], tags: ['tempete']))->readModel->id;
        $this->movePublication->execute(new MovePublicationRequest($coordinator, $review, 'submit'));

        $scheduled = $this->writePublication->execute(new WritePublicationRequest($coordinator, $france, 'fr', 'Journée mondiale des premiers secours', "Le deuxième samedi de septembre, nos équipes proposent des initiations gratuites dans toute la France.", categoryId: $categories['premiers-secours'], tags: ['secours', 'formation']))->readModel->id;
        $this->movePublication->execute(new MovePublicationRequest($admin, $scheduled, 'schedule', new \DateTimeImmutable('+7 days 08:00')->format(\DATE_ATOM)));

        $cover = $this->illustrations->add($coordinator, $france, 'monoxyde', 'Une chaudière, un nuage de monoxyde de carbone, un détecteur qui sonne et une fenêtre ouverte');
        $revised = $this->writePublication->execute(new WritePublicationRequest($coordinator, $france, 'fr', 'Monoxyde de carbone : attention', 'Faites vérifier vos appareils de chauffage.', categoryId: $categories['prevention'], tags: ['chauffage']))->readModel->id;
        $this->editPublication->execute(new EditPublicationRequest($coordinator, $revised, 'Monoxyde de carbone : un danger invisible', "Le monoxyde de carbone est inodore et mortel. Faites vérifier chaque année vos appareils de chauffage, aérez votre logement et installez un détecteur.\n\nMaux de tête, nausées, vertiges ? Sortez, aérez et appelez le 15.", categoryId: $categories['prevention'], tags: ['chauffage', 'hiver'], coverId: $cover));
        $this->publishPublication->execute(new PublishPublicationRequest($admin, $revised));
    }
}
