<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Application\UseCase\Ai\DecideSuggestion\DecideSuggestionRequest;
use App\Application\UseCase\Ai\DecideSuggestion\DecideSuggestionUseCase;
use App\Application\UseCase\Ai\SwitchAi\SwitchAiRequest;
use App\Application\UseCase\Ai\SwitchAi\SwitchAiUseCase;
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
use App\Application\UseCase\Knowledge\RewriteArticle\RewriteArticleRequest;
use App\Application\UseCase\Knowledge\RewriteArticle\RewriteArticleUseCase;
use App\Application\UseCase\Knowledge\WriteArticle\WriteArticleRequest;
use App\Application\UseCase\Knowledge\WriteArticle\WriteArticleUseCase;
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
use App\Domain\Entity\AiSuggestion;
use App\Domain\Entity\AiUsage;
use App\Domain\Exception\DomainException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\AiSuggestionRepositoryInterface;
use App\Domain\Port\Repository\AiUsageRepositoryInterface;
use App\Domain\ReadModel\Exercise\InjectView;
use App\Domain\ReadModel\Exercise\LessonView;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Ai\AiSuggestionId;
use App\Domain\ValueObject\Ai\AiUsageId;
use App\Domain\ValueObject\Ai\UsageUnits;
use App\Domain\ValueObject\Knowledge\KnowledgeArticleId;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Slug;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoClock;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Volume data, ADESS Knowledge, Global Crisis and studies: articles in every status and level, the
 * suggestions and the usage log of an imaginary AI provider, exercises planned, running and finished
 * with their reviews, and studies at every step.
 */
final class LearningFixtures extends Fixture implements DependentFixtureInterface
{
    private const array ARTICLES_BY_STRUCTURE = ['ADESS-FR' => 28, 'ADESS-BE' => 9, 'ADESS-CI' => 9, 'ADESS-SN' => 7, 'ADESS-CM' => 7, 'ADESS-CA' => 7, 'ADESS-CH' => 6];
    private const array LEVELS = ['public', 'public', 'members', 'structure', 'public', 'members', 'restricted'];
    private const string PROVIDER = 'Modèle de démonstration (fictif)';

    public function __construct(
        private readonly Crew $crew,
        private readonly WriteArticleUseCase $write,
        private readonly RewriteArticleUseCase $rewrite,
        private readonly QualifyArticleUseCase $qualify,
        private readonly ClassifyArticleUseCase $classify,
        private readonly DecideArticleUseUseCase $decideUse,
        private readonly SwitchAiUseCase $switchAi,
        private readonly DecideSuggestionUseCase $decideSuggestion,
        private readonly AiSuggestionRepositoryInterface $suggestions,
        private readonly AiUsageRepositoryInterface $usages,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly ClockInterface $clock,
        private readonly PlanExerciseUseCase $plan,
        private readonly RegisterToExerciseUseCase $register,
        private readonly ScheduleInjectUseCase $scheduleInject,
        private readonly ConductExerciseUseCase $conduct,
        private readonly ReleaseInjectUseCase $release,
        private readonly RecordLessonUseCase $recordLesson,
        private readonly CapitaliseLessonUseCase $capitalise,
        private readonly OpenStudyUseCase $openStudy,
        private readonly AddStudyContributorUseCase $addContributor,
        private readonly WriteStudyAnalysisUseCase $analyse,
        private readonly MoveStudyUseCase $moveStudy,
        private readonly PublishStudyUseCase $publishStudy,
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
            $this->switchAi();
            foreach (Cast::codes() as $number => $code) {
                for ($index = 0; $index < self::ARTICLES_BY_STRUCTURE[$code]; ++$index) {
                    $manager->clear();
                    $this->article($code, $number, $index);
                }
                $this->exercises($code, $number);
                $manager->clear();
                $this->studies($code, $number);
            }
        } finally {
            DemoClock::back();
        }
    }

    /**
     * Activated for Belgium; activated then stopped for France, whose usage log remains.
     *
     * @throws DomainException
     */
    private function switchAi(): void
    {
        $admin = $this->crew->id(DemoDirectory::ADMIN);
        DemoClock::travel(-130);
        $this->switchAi->execute(new SwitchAiRequest($admin, $this->crew->structure('ADESS-FR'), true));
        $this->switchAi->execute(new SwitchAiRequest($admin, $this->crew->structure('ADESS-BE'), true));
        DemoClock::travel(-1, '17:30');
        $this->switchAi->execute(new SwitchAiRequest($admin, $this->crew->structure('ADESS-FR'), false));
    }

    /**
     * @throws DomainException
     */
    private function article(string $code, int $number, int $index): void
    {
        [$title, $content, $themes] = Cast::pick(KnowledgeCatalogue::ARTICLES, 0 === $number ? $index : 5 * $number + $index);
        $level = self::LEVELS[($number + $index) % 7];
        $day = -280 + intdiv(270 * $index, self::ARTICLES_BY_STRUCTURE[$code]);
        $author = $this->crew->member($code, $index, $day);
        $coordinator = $this->crew->coordinator($code, $index);
        DemoClock::travel($day, '20:30');
        $id = $this->write->execute(new WriteArticleRequest($author, $this->crew->structure($code), $title, $content, $level))->readModel->id;
        $this->classify->execute(new ClassifyArticleRequest($author, $id, $themes));

        $step = ($index + 2 * $number) % 9;
        if (6 === $step) {
            $this->acceptedSummary($code, $id, $author, $level, $day + 2);

            return;
        }
        DemoClock::travel($day + 1, '19:00');
        $this->qualify->execute(new QualifyArticleRequest($author, $id, 'submit'));
        if (7 === $step) {
            return;
        }
        DemoClock::travel($day + 3);
        if (8 === $step || 2 === $step) {
            $this->qualify->execute(new QualifyArticleRequest($coordinator, $id, 'request_changes'));
            DemoClock::travel($day + 5, '21:10');
            $this->rewrite->execute(new RewriteArticleRequest($author, $id, $title, $content."\n\nComplément après relecture : prévoir une fiche mémo d'une page.", $level));
            if (8 === $step) {
                return;
            }
            $this->qualify->execute(new QualifyArticleRequest($author, $id, 'submit'));
            DemoClock::travel($day + 7);
        }
        $this->qualify->execute(new QualifyArticleRequest($coordinator, $id, 'validate'));
        $this->uses($code, $id, $author, $level, $step, $day);
        if (5 === $step) {
            DemoClock::travel(min($day + 100, -1));
            $this->qualify->execute(new QualifyArticleRequest($coordinator, $id, 'archive'));
        }
    }

    /**
     * What an administrator decided of a validated article: its diffusion, its processing by an AI.
     *
     * @throws DomainException
     */
    private function uses(string $code, string $article, string $author, string $level, int $step, int $day): void
    {
        $admin = $this->crew->admin($code);
        DemoClock::travel($day + 9, '14:00');
        if (\in_array($level, ['public', 'members'], true) && 4 !== $step) {
            $this->decideUse->execute(new DecideArticleUseRequest($admin, $article, 'authorise_diffusion'));
            if (3 === $step) {
                DemoClock::travel(min($day + 60, -1));
                $this->decideUse->execute(new DecideArticleUseRequest($admin, $article, 'withdraw_diffusion'));
            }
        }
        if ('public' !== $level || !\in_array($code, ['ADESS-FR', 'ADESS-BE'], true)) {
            return;
        }
        $this->decideUse->execute(new DecideArticleUseRequest($admin, $article, 'allow_ai'));
        $this->suggestion($code, $article, $author, $step, max($day + 12, -125));
        if (1 === $step) {
            DemoClock::travel(-4);
            $this->decideUse->execute(new DecideArticleUseRequest($admin, $article, 'forbid_ai'));
        }
    }

    /**
     * A summary is added to the article by its author, which needs a draft.
     *
     * @throws DomainException
     */
    private function acceptedSummary(string $code, string $article, string $author, string $level, int $day): void
    {
        if ('public' !== $level || !\in_array($code, ['ADESS-FR', 'ADESS-BE'], true)) {
            return;
        }
        DemoClock::travel(max($day, -124), '14:00');
        $this->decideUse->execute(new DecideArticleUseRequest($this->crew->admin($code), $article, 'allow_ai'));
        $this->decideSuggestion->execute(new DecideSuggestionRequest($author, $this->suggested($code, $article, $author, 0, 0), true));
    }

    /**
     * The article is validated: a first summary was rejected, a second one waits.
     *
     * @throws DomainException
     */
    private function suggestion(string $code, string $article, string $author, int $step, int $day): void
    {
        foreach ([$day, -$step - 2] as $turn => $on) {
            DemoClock::travel(min($on, -2), '15:45');
            $suggestion = $this->suggested($code, $article, $author, $step, $turn);
            if (0 === $turn) {
                $this->decideSuggestion->execute(new DecideSuggestionRequest($author, $suggestion, false));
            }
        }
    }

    /**
     * No model is called: the suggestion and its cost are written here, as an imaginary provider
     * would have given them.
     *
     * @throws DomainException
     */
    private function suggested(string $code, string $article, string $author, int $step, int $turn): string
    {
        $structure = StructureId::make($this->crew->structure($code));
        $suggestion = new AiSuggestion(AiSuggestionId::make($this->idGenerator->generate()), KnowledgeArticleId::make($article), $structure, AccountId::make($author), new Text(Cast::pick(KnowledgeCatalogue::SUMMARIES, $step + $turn)), new Label(self::PROVIDER), $this->clock->now());
        $this->suggestions->save($suggestion);
        $this->usages->log(new AiUsage(AiUsageId::make($this->idGenerator->generate()), $structure, AccountId::make($author), new Slug('summary'), new Label(self::PROVIDER), new UsageUnits(140 + 35 * $step + 20 * $turn), $this->clock->now()));

        return $suggestion->id()->value();
    }

    /**
     * France played or planned the whole list; the others three exercises each.
     *
     * @throws DomainException
     */
    private function exercises(string $code, int $number): void
    {
        $structure = $this->crew->structure($code);
        $days = 0 === $number ? [-210, -160, -100, -45, 0, 12] : [-120 - 5 * $number, 0 === $number % 3 ? 0 : -30, 15 + $number];
        foreach ($days as $index => $day) {
            $exercise = Cast::pick(KnowledgeCatalogue::EXERCISES, $index + $number);
            $coordinator = $this->crew->coordinator($code, $index);
            $planned = min($day - 25, -3);
            DemoClock::travel($planned);
            $id = $this->plan->execute(new PlanExerciseRequest($coordinator, $structure, $exercise['title'], $exercise['scenario'], DemoDirectory::day($day)))->readModel->id;
            $injects = [];
            foreach ($exercise['injects'] as [$title, $message, $offset]) {
                $injects = $this->scheduleInject->execute(new ScheduleInjectRequest($coordinator, $id, $title, $message, $offset))->readModel->injects;
            }
            $players = [];
            for ($player = 0; $player < 4 + $index % 3 + (0 === $number ? 5 : 0); ++$player) {
                $players[$this->crew->member($code, $index + $player, $planned)] = true;
            }
            foreach (array_keys($players) as $turn => $player) {
                DemoClock::travel($planned + 1, \sprintf('%02d:15', 8 + $turn));
                $this->register->execute(new RegisterToExerciseRequest($player, $id));
            }
            if ($day <= 0) {
                $this->play($coordinator, $id, $injects, $exercise['lessons'], $day);
            }
        }
    }

    /**
     * The exercise of today is still running: its last injects are not released.
     *
     * @param list<InjectView>            $injects
     * @param list<array{string, string}> $lessons
     *
     * @throws DomainException
     */
    private function play(string $coordinator, string $exercise, array $injects, array $lessons, int $day): void
    {
        DemoClock::travel($day, 0 === $day ? '00:00' : '09:00');
        $this->conduct->execute(new ConductExerciseRequest($coordinator, $exercise, 'start'));
        foreach (0 === $day ? \array_slice($injects, 0, 1) : $injects as $inject) {
            DemoClock::travel($day, \sprintf('%02d:%02d', (0 === $day ? 0 : 9) + intdiv($inject->offsetMinutes, 60), $inject->offsetMinutes % 60));
            $this->release->execute(new ReleaseInjectRequest($coordinator, $inject->id));
        }
        if (0 === $day) {
            return;
        }
        DemoClock::travel($day, '12:30');
        $this->conduct->execute(new ConductExerciseRequest($coordinator, $exercise, 'finish'));
        foreach ($lessons as $index => [$kind, $content]) {
            DemoClock::travel($day + 2, \sprintf('17:%02d', 10 * $index));
            $recorded = $this->recordLesson->execute(new RecordLessonRequest($coordinator, $exercise, $kind, $content))->readModel->lessons;
            if (0 === $index && $day < -90) {
                $lesson = array_find($recorded, static fn (LessonView $view): bool => $view->content === $content) ?? throw new \LogicException('The lesson was just recorded.');
                $article = $this->capitalise->execute(new CapitaliseLessonRequest($coordinator, $lesson->id, 'RETEX : '.mb_lcfirst(rtrim(mb_substr($content, 0, 100), '.')), 'members'))->readModel->id;
                $this->qualify->execute(new QualifyArticleRequest($coordinator, $article, 'submit'));
            }
        }
    }

    /**
     * @throws DomainException
     */
    private function studies(string $code, int $number): void
    {
        $structure = $this->crew->structure($code);
        $steps = 0 === $number ? ['published', 'published', 'validated', 'in_review', 'changes', 'draft', 'open', 'published'] : [Cast::pick(['published', 'in_review', 'validated'], $number), Cast::pick(['draft', 'published', 'open'], $number)];
        foreach ($steps as $index => $step) {
            [$title, $problem, $analysis] = Cast::pick(KnowledgeCatalogue::STUDIES, 2 * $number + $index);
            $day = -190 + 20 * $index;
            [$lead, $reviewer] = [$this->crew->coordinator($code, $index), $this->crew->coordinator($code, $index + 1)];
            DemoClock::travel($day);
            $id = $this->openStudy->execute(new OpenStudyRequest($lead, $structure, $title, $problem))->readModel->id;
            $contributors = array_unique([Cast::pick(Cast::membersOn($code, $day), $index), Cast::pick(Cast::membersOn($code, $day), $index + 2)]);
            foreach ($contributors as $email) {
                $this->addContributor->execute(new AddStudyContributorRequest($lead, $id, $email));
            }
            if ('open' === $step) {
                continue;
            }
            DemoClock::travel($day + 15, '20:00');
            $writer = $this->crew->id($contributors[0]);
            $this->analyse->execute(new WriteStudyAnalysisRequest($writer, $id, $analysis));
            if ('draft' === $step) {
                continue;
            }
            $this->moveStudy->execute(new MoveStudyRequest($writer, $id, 'submit'));
            if ('in_review' === $step) {
                continue;
            }
            DemoClock::travel($day + 22);
            $this->moveStudy->execute(new MoveStudyRequest($reviewer, $id, 'changes' === $step ? 'request_changes' : 'validate'));
            if ('published' !== $step) {
                continue;
            }
            DemoClock::travel($day + 25);
            $level = 0 === $index % 2 ? 'public' : 'members';
            $article = $this->publishStudy->execute(new PublishStudyRequest($reviewer, $id, $level))->readModel->articleId ?? throw new \LogicException('A published study has its article.');
            $this->classify->execute(new ClassifyArticleRequest($reviewer, $article, [Cast::pick(['climate', 'health', 'volunteering', 'food-aid'], $index)]));
            $this->decideUse->execute(new DecideArticleUseRequest($this->crew->admin($code), $article, 'authorise_diffusion'));
        }
    }
}
