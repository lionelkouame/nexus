<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Application\UseCase\Improvement\AddActionProof\AddActionProofRequest;
use App\Application\UseCase\Improvement\AddActionProof\AddActionProofUseCase;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionRequest;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionUseCase;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionRequest;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionUseCase;
use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanRequest;
use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanUseCase;
use App\Application\UseCase\Improvement\RecordPlanReview\RecordPlanReviewRequest;
use App\Application\UseCase\Improvement\RecordPlanReview\RecordPlanReviewUseCase;
use App\Application\UseCase\Improvement\ReexamineSuggestion\ReexamineSuggestionRequest;
use App\Application\UseCase\Improvement\ReexamineSuggestion\ReexamineSuggestionUseCase;
use App\Application\UseCase\Improvement\SchedulePlanReview\SchedulePlanReviewRequest;
use App\Application\UseCase\Improvement\SchedulePlanReview\SchedulePlanReviewUseCase;
use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionRequest;
use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionUseCase;
use App\Application\UseCase\Organisation\ChangeOrganisationStatus\ChangeOrganisationStatusRequest;
use App\Application\UseCase\Organisation\ChangeOrganisationStatus\ChangeOrganisationStatusUseCase;
use App\Application\UseCase\Report\DecideIndicatorSharing\DecideIndicatorSharingRequest;
use App\Application\UseCase\Report\DecideIndicatorSharing\DecideIndicatorSharingUseCase;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeRequest;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeUseCase;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeRequest;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeUseCase;
use App\Domain\Entity\WatchedSource;
use App\Domain\Exception\DomainException;
use App\Domain\Port\Repository\ExerciseRepositoryInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ReadModel\Watch\SourceChangeDetails;
use App\Domain\ValueObject\Exercise\LessonKind;
use App\Domain\ValueObject\Improvement\ActionCompletion;
use App\Domain\ValueObject\Improvement\PlanActionStatus;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoClock;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Volume data, improvement plans: suggestions and actions in every state, some late, reviews, what
 * organisations share with the collective reports, then a reference that evolves and the
 * re-examinations it calls for. Suspended and ended organisations stop at the end: their space
 * closes then, so everything else they did is loaded before.
 *
 * @phpstan-import-type DemoOrganisation from OrganisationCatalogue
 */
final class ImprovementFixtures extends Fixture implements DependentFixtureInterface
{
    /** The day the reference followed by ADESS France is replaced. */
    private const int EVOLUTION = -44;

    /** What becomes of a suggestion received long enough ago, then of a recent one. */
    private const array OLD_OUTCOMES = ['verified', 'late', 'closed', 'postponed', 'reopened', 'verified', 'refused', 'rescheduled', 'declared', 'abandoned', 'verified', 'reassigned', 'withdrawn', 'resumed', 'in_progress'];
    private const array RECENT_OUTCOMES = ['received', 'accepted', 'consulted', 'in_progress', 'declared', 'postponed', 'received', 'refused'];

    /** @var array<string, string|null> improvement lesson of an exercise, by structure */
    private array $lessons = [];

    /** @var list<array{string, DemoOrganisation, string}> suggestions resting on the reference: structure, organisation, suggestion */
    private array $followed = [];

    public function __construct(
        private readonly Crew $crew,
        private readonly Registry $registry,
        private readonly ExerciseRepositoryInterface $exercises,
        private readonly WatchedSourceRepositoryInterface $sources,
        private readonly ImprovementPlanRepositoryInterface $plans,
        private readonly SubmitSuggestionUseCase $submit,
        private readonly DecidePlanSuggestionUseCase $decide,
        private readonly AdvancePlanActionUseCase $advance,
        private readonly AddActionProofUseCase $prove,
        private readonly GetImprovementPlanUseCase $getPlan,
        private readonly SchedulePlanReviewUseCase $scheduleReview,
        private readonly RecordPlanReviewUseCase $recordReview,
        private readonly ReexamineSuggestionUseCase $reexamine,
        private readonly ReportSourceChangeUseCase $reportChange,
        private readonly DecideSourceChangeUseCase $decideChange,
        private readonly DecideIndicatorSharingUseCase $share,
        private readonly ChangeOrganisationStatusUseCase $changeStatus,
    ) {}

    public function getDependencies(): array
    {
        return [LearningFixtures::class, ExpertiseFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        try {
            $turn = 0;
            foreach (OrganisationCatalogue::ORGANISATIONS as $code => $organisations) {
                $this->lessons[$code] = $this->lesson($code);
                foreach ($organisations as $organisation) {
                    if (Registry::works($organisation)) {
                        $manager->clear();
                        $this->organisation($manager, $code, $organisation, ++$turn);
                    }
                }
            }
            $manager->clear();
            $this->reexaminations($this->evolve());
            foreach (OrganisationCatalogue::ORGANISATIONS as $code => $organisations) {
                foreach ($organisations as $organisation) {
                    $this->status($code, $organisation);
                }
            }
        } finally {
            DemoClock::back();
        }
    }

    /**
     * @param DemoOrganisation $organisation
     *
     * @throws DomainException
     */
    private function organisation(ObjectManager $manager, string $code, array $organisation, int $turn): void
    {
        $id = $this->id($code, $organisation);
        $representative = $this->crew->id(Registry::representative($organisation['key']));
        $this->sharing($id, $representative, $organisation['sharing'], $organisation['day'] + 6);
        $this->reviews($id, $representative, $organisation['day'], Registry::lastDay($organisation['state']), $turn);

        $people = array_column($this->getPlan->execute(new GetImprovementPlanRequest($representative, $id))->readModel->people, 'accessId', 'name');

        $first = $organisation['day'] + 10;
        $last = Registry::lastDay($organisation['state']) - 1;
        $count = min(10, max(5, intdiv($last - $first, 20)));
        for ($index = 0; $index < $count; ++$index) {
            $manager->clear();
            $day = $first + intdiv(($last - $first) * $index, $count - 1);
            $old = $day < $last - 30;
            $outcome = $old ? Cast::pick(self::OLD_OUTCOMES, $index + 2 * $turn) : Cast::pick(self::RECENT_OUTCOMES, $index + $turn);
            $suggestion = $this->suggestion($code, $organisation, $id, $day, $index, $turn);
            $manager->clear();
            $this->follow($manager, $organisation, $people, $suggestion, $outcome, $day, $last, $index + $turn);
        }
    }

    /**
     * Proposed by the organisation itself, by the association, or after an exercise review; some rest
     * on the reference followed by the watch.
     *
     * @param DemoOrganisation $organisation
     *
     * @throws DomainException
     */
    private function suggestion(string $code, array $organisation, string $id, int $day, int $index, int $turn): string
    {
        [$title, $content, $nature, $finding] = Cast::pick(OrganisationCatalogue::SUGGESTIONS, $index + 3 * $turn);
        $own = 0 === $index % 3;
        $actor = $own ? $this->crew->id(Registry::representative($organisation['key'])) : $this->crew->admin($code);
        $referenceId = $day > -229 && $day < self::EVOLUTION && 0 === ($index + $turn) % 2 ? $this->reference($code) : null;
        $lesson = !$own && $day > -80 && 1 === $index % 4 ? $this->lessons[$code] : null;
        $justification = null;
        if (null !== $referenceId && 0 === $index % 5) {
            [$nature, $justification] = ['confirmed_obligation', 'Exemple fictif : l\'organisation accueille du public chaque jour.'];
        } elseif (7 === $index % 8) {
            [$finding, $justification] = ['not_applicable', 'Exemple fictif : l\'organisation n\'a pas de local ouvert au public.'];
        }
        DemoClock::travel($day, \sprintf('%02d:20', 9 + $index % 8));

        $suggestion = $this->submit->execute(new SubmitSuggestionRequest($actor, $id, $title, $content, $nature, $finding, $referenceId, lessonId: $lesson, applicability: 0 === $index % 2 ? 'Concerne tous les sites de l\'organisation.' : null, limits: 0 === $index % 4 ? 'Exemple fictif, à adapter à la situation réelle.' : null, justification: $justification))->readModel->id;
        if (null !== $referenceId) {
            $this->followed[] = [$code, $organisation, $suggestion];
        }

        return $suggestion;
    }

    /**
     * @param DemoOrganisation      $organisation
     * @param array<string, string> $people       access of each person, by name
     *
     * @throws DomainException
     */
    private function follow(ObjectManager $manager, array $organisation, array $people, string $suggestion, string $outcome, int $day, int $last, int $turn): void
    {
        $representative = $this->crew->id(Registry::representative($organisation['key']));
        $reason = Cast::pick(OrganisationCatalogue::REASONS, $turn);
        $on = static fn (int $after): int => min($day + $after, $last);
        if ('received' === $outcome) {
            return;
        }
        DemoClock::travel($on(2), '09:40');
        if ('consulted' === $outcome || 0 === $turn % 3) {
            $this->decide->execute(new DecidePlanSuggestionRequest($representative, $suggestion, 'consult'));
        }
        if ('consulted' === $outcome) {
            return;
        }
        DemoClock::travel($on(5), '16:10');
        if (\in_array($outcome, ['refused', 'withdrawn'], true)) {
            $this->decide->execute(new DecidePlanSuggestionRequest($representative, $suggestion, 'refused' === $outcome ? 'refuse' : 'withdraw', $reason));

            return;
        }
        if (\in_array($outcome, ['postponed', 'resumed'], true)) {
            $this->decide->execute(new DecidePlanSuggestionRequest($representative, $suggestion, 'postpone', $reason, DemoDirectory::day($day + 40 + $turn % 30)));
            if ('postponed' === $outcome) {
                return;
            }
            DemoClock::travel($on(25), '16:10');
        }
        $this->action($manager, $organisation, $people, $suggestion, $outcome, $day, $last, $turn);
    }

    /**
     * An accepted suggestion becomes an action. The person in charge declares it done and the
     * representative verifies it, unless they are the same: nobody verifies their own declaration.
     *
     * @param DemoOrganisation      $organisation
     * @param array<string, string> $people       access of each person, by name
     *
     * @throws DomainException
     */
    private function action(ObjectManager $manager, array $organisation, array $people, string $suggestion, string $outcome, int $day, int $last, int $turn): void
    {
        $representative = $this->crew->id(Registry::representative($organisation['key']));
        $name = null === $organisation['user'] || (0 === $turn % 4 && \in_array($outcome, ['accepted', 'late', 'in_progress', 'declared'], true)) ? $organisation['representative'] : $organisation['user'];
        $worker = $name === $organisation['representative'] ? $representative : $this->crew->id(Registry::user($organisation['key']));
        [, , , , $proof, $item] = Cast::pick(OrganisationCatalogue::SUGGESTIONS, $turn);
        $due = match ($outcome) {
            'late', 'rescheduled' => $day + 26,
            'accepted', 'in_progress', 'reassigned', 'resumed' => max($day + 30, 0) + 5 + $turn % 40,
            default => $day + 60,
        };
        $this->decide->execute(new DecidePlanSuggestionRequest($representative, $suggestion, 'accept', responsible: $people[$name] ?? null, dueOn: 'accepted' === $outcome && 0 === $turn % 3 ? null : DemoDirectory::day($due), expectedProof: $proof, relatedItem: $item));
        $action = ($this->plans->findActionOf(PlanSuggestionId::make($suggestion)) ?? throw new \LogicException('An accepted suggestion has its action.'))->id()->value();
        $on = static fn (int $after): int => min($day + $after, $last);
        $reason = Cast::pick(OrganisationCatalogue::REASONS, $turn + 3);
        if ('accepted' === $outcome || ('late' === $outcome && 0 === $turn % 2)) {
            return;
        }
        $manager->clear();
        DemoClock::travel($on(27 <= $last - $day ? 26 : 6), '17:00');
        $this->advance->execute(new AdvancePlanActionRequest($worker, $action, 'start'));
        if (\in_array($outcome, ['late', 'in_progress', 'resumed'], true)) {
            return;
        }
        if ('rescheduled' === $outcome) {
            $this->advance->execute(new AdvancePlanActionRequest($representative, $action, 'reschedule', $reason, DemoDirectory::day(12 + $turn % 50)));

            return;
        }
        if ('reassigned' === $outcome) {
            $this->advance->execute(new AdvancePlanActionRequest($representative, $action, 'reassign', responsible: $people[$organisation['representative']] ?? null));

            return;
        }
        if ('abandoned' === $outcome) {
            $this->advance->execute(new AdvancePlanActionRequest($representative, $action, 'close', $reason));

            return;
        }
        $manager->clear();
        DemoClock::travel($on(28), '11:45');
        if ('declared' !== $outcome || 0 === $turn % 2) {
            $this->prove->execute(new AddActionProofRequest($worker, $action, $proof.' — '.DemoDirectory::day($on(28)).' (exemple fictif)'));
        }
        $this->advance->execute(new AdvancePlanActionRequest($worker, $action, 'declare'));
        if ('declared' === $outcome || $worker === $representative) {
            return;
        }
        $manager->clear();
        DemoClock::travel($on(30), '09:05');
        $this->advance->execute(new AdvancePlanActionRequest($representative, $action, 'verify'));
        if ('closed' === $outcome || 'reopened' === $outcome) {
            DemoClock::travel($on(48), '14:00');
            $this->advance->execute(new AdvancePlanActionRequest($representative, $action, 'closed' === $outcome ? 'close' : 'reopen', 'closed' === $outcome ? null : $reason));
        }
    }

    /**
     * @throws DomainException
     */
    private function sharing(string $organisation, string $representative, ?string $level, int $day): void
    {
        if (null === $level) {
            return;
        }
        $mixed = ['observed_activity' => 'international', 'requests' => 'national', 'documented_actions' => 'none'];
        DemoClock::travel($day);
        foreach ('mixed' === $level ? $mixed : array_fill_keys(['observed_activity', 'requests', 'documented_actions', 'collective_needs'], $level) as $indicator => $chosen) {
            $this->share->execute(new DecideIndicatorSharingRequest($representative, $organisation, $indicator, $chosen));
        }
        if ('mixed' === $level) {
            DemoClock::travel($day + 60);
            $this->share->execute(new DecideIndicatorSharingRequest($representative, $organisation, 'documented_actions', 'national'));
        }
    }

    /**
     * One review recorded and planned again, one overdue, one to come.
     *
     * @throws DomainException
     */
    private function reviews(string $organisation, string $representative, int $day, int $last, int $turn): void
    {
        foreach (['recorded', 'overdue', 'planned'] as $index => $state) {
            [$kind, $title, $outcome, $followUp] = Cast::pick(OrganisationCatalogue::REVIEWS, $turn + $index);
            DemoClock::travel($day + 12 + $index);
            $next = 'planned' === $state ? 14 + 5 * $turn : min($day + 70, $last - 5);
            $review = $this->scheduleReview->execute(new SchedulePlanReviewRequest($representative, $organisation, $kind, $title.' (exemple fictif)', DemoDirectory::day($next), 'recorded' === $state ? DemoDirectory::day($day) : null))->readModel->id;
            if ('recorded' === $state) {
                DemoClock::travel($next - 2, '15:00');
                $this->recordReview->execute(new RecordPlanReviewRequest($representative, $review, $outcome, 0 === $turn % 3 ? null : $followUp, 0 === $turn % 4 ? null : DemoDirectory::day(90 + $turn)));
            }
        }
    }

    /**
     * France: the reference is replaced. Belgium: a proposal is only announced. Ivory Coast: its
     * repeal is confirmed. Senegal: a change waits for its validation. Cameroon: the reference is
     * withdrawn without any replacement.
     *
     * @return array<string, array{string, string}> the change and what it means for the plans, by structure
     *
     * @throws DomainException
     */
    private function evolve(): array
    {
        $evolutions = [];
        foreach ([
            'ADESS-FR' => ['modification', 'Référence fictive PREP-07, version 2', 'Texte fictif : la vérification annuelle devient semestrielle.', 'replaced'],
            'ADESS-BE' => ['proposal', 'Projet fictif PREP-08', 'Texte fictif en consultation : il annonce une révision de la référence.', 'signal'],
            'ADESS-CI' => ['repeal', 'Abrogation fictive de PREP-07', 'Texte fictif : la référence PREP-07 n\'est plus maintenue.', 'repealed'],
            'ADESS-SN' => ['modification', 'Référence fictive PREP-07, rectificatif', 'Texte fictif : précision sur les effectifs concernés.', 'signal'],
        ] as $code => [$nature, $reference, $summary, $evolution]) {
            $source = $this->source($code);
            DemoClock::travel(self::EVOLUTION, '08:50');
            $changes = $this->reportChange->execute(new ReportSourceChangeRequest($this->crew->coordinator($code), $source->id()->value(), $nature, $reference, $summary, 'Exemple sans portée juridique.', DemoDirectory::day(self::EVOLUTION - 2), 'proposal' === $nature ? null : DemoDirectory::day(self::EVOLUTION)))->readModel->changes;
            $change = (array_find($changes, static fn (SourceChangeDetails $details): bool => $details->reference === $reference) ?? throw new \LogicException('The change was just reported.'))->id;
            $evolutions[$code] = [$change, $evolution];
            if ('ADESS-SN' === $code) {
                continue;
            }
            DemoClock::travel(self::EVOLUTION + 1);
            $this->decideChange->execute(new DecideSourceChangeRequest($this->crew->coordinator($code, 1), $change, 'validate'));
            if ('modification' === $nature) {
                DemoClock::travel(self::EVOLUTION + 2);
                $this->decideChange->execute(new DecideSourceChangeRequest($this->crew->admin($code), $change, 'activate'));
            }
        }
        $withdrawn = $this->reference('ADESS-CM');
        DemoClock::travel(self::EVOLUTION);
        $this->decideChange->execute(new DecideSourceChangeRequest($this->crew->admin('ADESS-CM'), $withdrawn, 'withdraw', 'Référence retirée par l\'éditeur fictif.'));
        $evolutions['ADESS-CM'] = [$withdrawn, 'no_longer_valid'];

        return $evolutions;
    }

    /**
     * Three out of four suggestions concerned were examined again, with every possible outcome. The
     * others, refused or given up, do not depend on the reference any more.
     *
     * @param array<string, array{string, string}> $evolutions
     *
     * @throws DomainException
     */
    private function reexaminations(array $evolutions): void
    {
        foreach ($this->followed as $turn => [$code, $organisation, $suggestionId]) {
            [$changeId, $kind] = $evolutions[$code] ?? [null, null];
            if (null === $changeId || null === $kind || 3 === $turn % 4 || 'ended' === $organisation['state']) {
                continue;
            }
            $suggestion = $this->plans->getSuggestion(PlanSuggestionId::make($suggestionId));
            $action = $this->plans->findActionOf($suggestion->id());
            $abandoned = PlanActionStatus::Closed === $action?->status() && ActionCompletion::None === $action->completion();
            if ($abandoned || (null === $action && !$suggestion->status()->isDecidable())) {
                continue;
            }
            DemoClock::travel(self::EVOLUTION + 6 + $turn % 10, \sprintf('%02d:30', 9 + $turn % 8));
            $representative = $this->crew->id(Registry::representative($organisation['key']));
            $done = false === ($action?->status()->isPending() ?? true);
            $outcome = match (true) {
                'signal' !== $kind && $done && 0 === $turn % 2 => 'reopen',
                'replaced' === $kind && 1 === $turn % 4 => 'replace',
                2 === $turn % 4 => 'postpone',
                default => 'keep',
            };
            $this->reexamine->execute(new ReexamineSuggestionRequest($representative, $suggestionId, $changeId, $kind, $outcome, match ($outcome) {
                'reopen' => 'La preuve ne couvre pas la nouvelle version (exemple fictif).',
                'replace' => 'La nouvelle version change la fréquence attendue (exemple fictif).',
                'postpone' => 'À revoir après la réunion d\'équipe (exemple fictif).',
                default => 'Sans effet sur ce qui a été décidé (exemple fictif).',
            }, 'postpone' === $outcome ? DemoDirectory::day(-10 + $turn % 40) : null));
        }
    }

    /**
     * @param DemoOrganisation $organisation
     *
     * @throws DomainException
     */
    private function status(string $code, array $organisation): void
    {
        $decisions = match ($organisation['state']) {
            'suspended' => [[Registry::lastDay('suspended') + 1, 'suspend', 'Convention arrivée à échéance, renouvellement en attente (exemple fictif).']],
            'ended' => [[Registry::lastDay('ended') + 1, 'end', 'Activité arrêtée (exemple fictif).']],
            'reinstated' => [[-21, 'suspend', 'Changement de direction en cours (exemple fictif).'], [-7, 'reinstate', 'Nouvelle convention signée (exemple fictif).']],
            default => [],
        };
        foreach ($decisions as [$day, $decision, $reason]) {
            DemoClock::travel($day, '12:00');
            $this->changeStatus->execute(new ChangeOrganisationStatusRequest($this->crew->admin($code), $this->id($code, $organisation), $decision, reason: $reason));
        }
    }

    /**
     * @param DemoOrganisation $organisation
     *
     * @throws DomainException
     */
    private function id(string $code, array $organisation): string
    {
        return $this->registry->organisation($code, Registry::identifier($organisation['key'], $organisation['name']))->id()->value();
    }

    /**
     * @throws DomainException
     */
    private function source(string $code): WatchedSource
    {
        return array_find($this->sources->ofStructure(StructureId::make($this->crew->structure($code))), static fn (WatchedSource $source): bool => GovernanceFixtures::EVOLVING_SOURCE === $source->name()->value()) ?? throw new \LogicException('The demo source is missing.');
    }

    /**
     * The reference in use before its evolution.
     *
     * @throws DomainException
     */
    private function reference(string $code): string
    {
        $reference = $this->sources->changesWithStatus($this->source($code)->id(), ChangeStatus::Active)[0] ?? throw new \LogicException('The demo reference is missing.');

        return $reference->id()->value();
    }

    /**
     * An improvement noted during an exercise of the structure, old enough to be suggested.
     *
     * @throws DomainException
     */
    private function lesson(string $code): ?string
    {
        foreach ($this->exercises->ofStructure(StructureId::make($this->crew->structure($code))) as $exercise) {
            foreach ($this->exercises->lessonsOf($exercise->id()) as $lesson) {
                if (LessonKind::Improvement === $lesson->kind() && $lesson->createdAt() < new \DateTimeImmutable('-85 days')) {
                    return $lesson->id()->value();
                }
            }
        }

        return null;
    }
}
