<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Application\UseCase\Exercise\CapitaliseLesson\CapitaliseLessonRequest;
use App\Application\UseCase\Exercise\CapitaliseLesson\CapitaliseLessonUseCase;
use App\Application\UseCase\Exercise\ConductExercise\ConductExerciseRequest;
use App\Application\UseCase\Exercise\ConductExercise\ConductExerciseUseCase;
use App\Application\UseCase\Exercise\PlanExercise\PlanExerciseRequest;
use App\Application\UseCase\Exercise\PlanExercise\PlanExerciseUseCase;
use App\Application\UseCase\Exercise\RecordLesson\RecordLessonRequest;
use App\Application\UseCase\Exercise\RecordLesson\RecordLessonUseCase;
use App\Application\UseCase\Exercise\RegisterToExercise\RegisterToExerciseRequest;
use App\Application\UseCase\Exercise\RegisterToExercise\RegisterToExerciseUseCase;
use App\Application\UseCase\Exercise\ReleaseInject\ReleaseInjectRequest;
use App\Application\UseCase\Exercise\ReleaseInject\ReleaseInjectUseCase;
use App\Application\UseCase\Exercise\ScheduleInject\ScheduleInjectRequest;
use App\Application\UseCase\Exercise\ScheduleInject\ScheduleInjectUseCase;
use App\Application\UseCase\Knowledge\ClassifyArticle\ClassifyArticleRequest;
use App\Application\UseCase\Knowledge\ClassifyArticle\ClassifyArticleUseCase;
use App\Application\UseCase\Knowledge\DecideArticleUse\DecideArticleUseRequest;
use App\Application\UseCase\Knowledge\DecideArticleUse\DecideArticleUseUseCase;
use App\Application\UseCase\Knowledge\QualifyArticle\QualifyArticleRequest;
use App\Application\UseCase\Knowledge\QualifyArticle\QualifyArticleUseCase;
use App\Application\UseCase\Knowledge\WriteArticle\WriteArticleRequest;
use App\Application\UseCase\Knowledge\WriteArticle\WriteArticleUseCase;
use App\Application\UseCase\Publication\PublishPublication\PublishPublicationRequest;
use App\Application\UseCase\Publication\PublishPublication\PublishPublicationUseCase;
use App\Application\UseCase\Publication\WritePublication\WritePublicationRequest;
use App\Application\UseCase\Publication\WritePublication\WritePublicationUseCase;
use App\Application\UseCase\Study\AddStudyContributor\AddStudyContributorRequest;
use App\Application\UseCase\Study\AddStudyContributor\AddStudyContributorUseCase;
use App\Application\UseCase\Study\MoveStudy\MoveStudyRequest;
use App\Application\UseCase\Study\MoveStudy\MoveStudyUseCase;
use App\Application\UseCase\Study\OpenStudy\OpenStudyRequest;
use App\Application\UseCase\Study\OpenStudy\OpenStudyUseCase;
use App\Application\UseCase\Study\PublishStudy\PublishStudyRequest;
use App\Application\UseCase\Study\PublishStudy\PublishStudyUseCase;
use App\Application\UseCase\Study\WriteStudyAnalysis\WriteStudyAnalysisRequest;
use App\Application\UseCase\Study\WriteStudyAnalysis\WriteStudyAnalysisUseCase;
use App\Domain\Exception\DomainException;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Demo of ADESS Knowledge, Global Crisis, studies and public sites: qualified and draft articles, a
 * finished exercise whose RETEX became an article, a planned exercise, a published study and a
 * draft one, and news items on the French and Belgian sites.
 */
final class KnowledgeFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(
        private readonly DemoDirectory $directory,
        private readonly WriteArticleUseCase $writeArticle,
        private readonly QualifyArticleUseCase $qualifyArticle,
        private readonly ClassifyArticleUseCase $classifyArticle,
        private readonly DecideArticleUseUseCase $decideArticleUse,
        private readonly PlanExerciseUseCase $planExercise,
        private readonly RegisterToExerciseUseCase $registerToExercise,
        private readonly ScheduleInjectUseCase $scheduleInject,
        private readonly ConductExerciseUseCase $conductExercise,
        private readonly ReleaseInjectUseCase $releaseInject,
        private readonly RecordLessonUseCase $recordLesson,
        private readonly CapitaliseLessonUseCase $capitaliseLesson,
        private readonly OpenStudyUseCase $openStudy,
        private readonly AddStudyContributorUseCase $addContributor,
        private readonly WriteStudyAnalysisUseCase $writeAnalysis,
        private readonly MoveStudyUseCase $moveStudy,
        private readonly PublishStudyUseCase $publishStudy,
        private readonly WritePublicationUseCase $writePublication,
        private readonly PublishPublicationUseCase $publishPublication,
        private readonly DemoIllustrations $illustrations,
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
        $coordinator = $this->directory->account(DemoDirectory::COORDINATOR);
        $reviewer = $this->directory->account(DemoDirectory::REVIEWER);
        $volunteer = $this->directory->account(DemoDirectory::VOLUNTEER);

        $this->knowledge($france, $volunteer, $coordinator, $this->directory->account(DemoDirectory::STRUCTURE_ADMIN));
        $this->crisis($france, $coordinator, $volunteer);
        $this->studies($france, $coordinator, $reviewer, $volunteer);
        $this->sites($france, $coordinator);
    }

    /**
     * The validated public article is also authorised for diffusion outside ADESS France by an
     * administrator of the structure: validating its content does not diffuse it (LOT 01). Its
     * processing by an AI is not allowed.
     *
     * @throws DomainException
     */
    private function knowledge(string $france, string $volunteer, string $coordinator, string $structureAdmin): void
    {
        $article = $this->writeArticle->execute(new WriteArticleRequest($volunteer, $france, 'Organiser une distribution alimentaire', "Préparer les colis la veille, prévoir un accueil des familles et un circuit à sens unique.\nNoter les besoins particuliers (bébés, régimes).", 'public'))->readModel->id;
        $this->qualifyArticle->execute(new QualifyArticleRequest($volunteer, $article, 'submit'));
        $this->qualifyArticle->execute(new QualifyArticleRequest($coordinator, $article, 'validate'));
        $this->classifyArticle->execute(new ClassifyArticleRequest($coordinator, $article, ['food-aid']));
        $this->decideArticleUse->execute(new DecideArticleUseRequest($structureAdmin, $article, 'authorise_diffusion'));

        $this->writeArticle->execute(new WriteArticleRequest($volunteer, $france, 'Accueillir un nouveau bénévole', 'Présenter l\'association, la charte et le référent de mission.', 'members'));
    }

    /**
     * @throws DomainException
     */
    private function crisis(string $france, string $coordinator, string $volunteer): void
    {
        $flood = $this->planExercise->execute(new PlanExerciseRequest($coordinator, $france, 'Crue de la Saône', 'Montée des eaux à Lyon : évacuation d\'un quartier et hébergement d\'urgence.', DemoDirectory::day(0)))->readModel->id;
        $this->registerToExercise->execute(new RegisterToExerciseRequest($volunteer, $flood));
        $inject = $this->scheduleInject->execute(new ScheduleInjectRequest($coordinator, $flood, 'Appel de la préfecture', 'Demande d\'ouverture d\'un gymnase pour 80 personnes.', 30))->readModel->injects[0]->id;
        $this->scheduleInject->execute(new ScheduleInjectRequest($coordinator, $flood, 'Coupure d\'électricité', 'Le gymnase n\'a plus de courant.', 90));
        $this->conductExercise->execute(new ConductExerciseRequest($coordinator, $flood, 'start'));
        $this->releaseInject->execute(new ReleaseInjectRequest($coordinator, $inject));
        $this->conductExercise->execute(new ConductExerciseRequest($coordinator, $flood, 'finish'));
        $this->recordLesson->execute(new RecordLessonRequest($coordinator, $flood, 'improvement', 'Prévoir un groupe électrogène dans chaque lieu d\'hébergement d\'urgence.'));
        $lessons = $this->recordLesson->execute(new RecordLessonRequest($coordinator, $flood, 'strength', 'La chaîne d\'alerte des bénévoles a fonctionné en moins de 20 minutes.'))->readModel->lessons;
        $this->capitaliseLesson->execute(new CapitaliseLessonRequest($coordinator, $lessons[0]->id, 'Hébergement d\'urgence : prévoir l\'énergie', 'members'));

        $this->planExercise->execute(new PlanExerciseRequest($coordinator, $france, 'Canicule en EHPAD', 'Vague de chaleur : visites aux personnes isolées.', DemoDirectory::day(21)));
    }

    /**
     * @throws DomainException
     */
    private function studies(string $france, string $coordinator, string $reviewer, string $volunteer): void
    {
        $study = $this->openStudy->execute(new OpenStudyRequest($coordinator, $france, 'Précarité alimentaire des familles', 'Pourquoi certaines familles ne viennent-elles plus aux distributions ?'))->readModel->id;
        $this->addContributor->execute(new AddStudyContributorRequest($coordinator, $study, DemoDirectory::VOLUNTEER));
        $this->writeAnalysis->execute(new WriteStudyAnalysisRequest($volunteer, $study, 'Les horaires de distribution (en semaine, 14 h) ne conviennent plus aux familles qui travaillent. Une distribution le samedi matin est recommandée.'));
        $this->moveStudy->execute(new MoveStudyRequest($volunteer, $study, 'submit'));
        $this->moveStudy->execute(new MoveStudyRequest($reviewer, $study, 'validate'));
        $published = $this->publishStudy->execute(new PublishStudyRequest($reviewer, $study, 'public'))->readModel->articleId;
        if (null !== $published) {
            $this->decideArticleUse->execute(new DecideArticleUseRequest($this->directory->account(DemoDirectory::STRUCTURE_ADMIN), $published, 'authorise_diffusion'));
        }

        $this->openStudy->execute(new OpenStudyRequest($coordinator, $france, 'Fidélisation des bénévoles', 'Combien de bénévoles restent actifs après six mois, et pourquoi ?'));
    }

    /**
     * @throws DomainException
     */
    private function sites(string $france, string $coordinator): void
    {
        $cover = $this->illustrations->add($coordinator, $france, 'collecte', 'Cartons de vêtements chauds, bonnet et écharpe sous la neige');
        $news = $this->writePublication->execute(new WritePublicationRequest($coordinator, $france, 'fr', 'Collecte d\'hiver : nous avons besoin de vous', 'Déposez vos vêtements chauds dans nos points de collecte jusqu\'au 31 janvier.', coverId: $cover))->readModel->id;
        $this->publishPublication->execute(new PublishPublicationRequest($this->directory->account(DemoDirectory::STRUCTURE_ADMIN), $news));
        $this->writePublication->execute(new WritePublicationRequest($coordinator, $france, 'fr', 'Assemblée générale 2027', 'Brouillon : ordre du jour à compléter.'));

        $belgium = $this->directory->structure('ADESS-BE');
        $belgianAdmin = $this->directory->account(DemoDirectory::BELGIAN_ADMIN);
        $cover = $this->illustrations->add($belgianAdmin, $belgium, 'collecte', 'Cartons de vêtements chauds, bonnet et écharpe sous la neige');
        foreach ([['fr', 'Collecte de vêtements à Bruxelles', 'Rendez-vous samedi à la maison de quartier.'], ['nl', 'Kledinginzameling in Brussel', 'Afspraak zaterdag in het buurthuis.']] as [$language, $title, $body]) {
            $id = $this->writePublication->execute(new WritePublicationRequest($belgianAdmin, $belgium, $language, $title, $body, coverId: $cover))->readModel->id;
            $this->publishPublication->execute(new PublishPublicationRequest($belgianAdmin, $id));
        }
    }
}
