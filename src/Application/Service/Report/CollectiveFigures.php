<?php

declare(strict_types=1);

namespace App\Application\Service\Report;

use App\Application\Service\Improvement\ActionHistory;
use App\Domain\Entity\ActionProof;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\PlanEvent;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\IndicatorSharingRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Expertise\DeliverableKind;
use App\Domain\ValueObject\Improvement\ActionProgress;
use App\Domain\ValueObject\Improvement\ReportPeriod;
use App\Domain\ValueObject\Report\AnswerState;
use App\Domain\ValueObject\Report\CollectiveMeasure;
use App\Domain\ValueObject\Report\SharedIndicator;
use App\Domain\ValueObject\Report\SharingLevel;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * Counts what the organisations expressly allowed, and nothing else: the plan of an organisation is
 * not even read for an indicator it does not share. This is the only way out of a private space
 * towards a collective report (ADR 0026). Nothing is stored, so a withdrawal works at once.
 */
final readonly class CollectiveFigures
{
    public function __construct(
        private OrganisationRepositoryInterface $organisations,
        private IndicatorSharingRepositoryInterface $sharing,
        private ImprovementPlanRepositoryInterface $plans,
        private ExpertiseRepositoryInterface $expertise,
    ) {}

    /**
     * @return list<Organisation> admitted, fictitious or not as asked
     */
    public function organisations(StructureId $structureId, bool $fictitious = false): array
    {
        return array_values(array_filter($this->organisations->ofStructure($structureId), static fn (Organisation $organisation): bool => $organisation->isAdmitted() && $fictitious === $organisation->isFictitious()));
    }

    public function of(Organisation $organisation, SharingLevel $reader, ReportPeriod $period): SharedFigures
    {
        $levels = [];
        foreach ($this->sharing->decisionsOf($organisation->id()) as $decision) {
            $levels[$decision->indicator()->value] = $decision->level();
        }
        $answers = [];
        $values = [];
        foreach (SharedIndicator::cases() as $indicator) {
            $level = $levels[$indicator->value] ?? null;
            if (null === $level || !$level->includes($reader)) {
                $answers[$indicator->value] = null === $level ? AnswerState::NoAnswer : AnswerState::NotShared;
                continue;
            }
            $counted = $this->count($organisation, $indicator, $period);
            $answers[$indicator->value] = match (true) {
                null === $counted => AnswerState::NoData,
                0 === array_sum($counted) => AnswerState::NoActivity,
                default => AnswerState::Shared,
            };
            $values += $counted ?? [];
        }

        return new SharedFigures($answers, $values);
    }

    /**
     * @return array<string, int>|null null when there is nothing to count from
     */
    private function count(Organisation $organisation, SharedIndicator $indicator, ReportPeriod $period): ?array
    {
        if (Day::of($organisation->registeredAt())->isAfter($period->to)) {
            return null;
        }

        return match ($indicator) {
            SharedIndicator::ObservedActivity, SharedIndicator::DocumentedActions => $this->countPlan($organisation, $indicator, $period),
            SharedIndicator::Requests => [CollectiveMeasure::ExpertiseRequests->value => \count($this->requests($organisation, $period))],
            SharedIndicator::CollectiveNeeds => $this->countNeeds($organisation, $period),
        };
    }

    /**
     * @return array<string, int>|null null while the organisation has never used its plan
     */
    private function countPlan(Organisation $organisation, SharedIndicator $indicator, ReportPeriod $period): ?array
    {
        $events = array_values(array_filter($this->plans->eventsOf($organisation->id()), static fn (PlanEvent $event): bool => !Day::of($event->occurredAt())->isAfter($period->to)));
        if ([] === $events) {
            return null;
        }
        if (SharedIndicator::ObservedActivity === $indicator) {
            return [CollectiveMeasure::ActiveOrganisations->value => array_any($events, static fn (PlanEvent $event): bool => $period->contains($event->occurredAt())) ? 1 : 0];
        }
        $history = new ActionHistory($events);
        $followed = 0;
        $documented = 0;
        $verified = 0;
        foreach ($this->plans->actionsOf($organisation->id()) as $action) {
            $progress = $history->progressOn($action, $period->to);
            if (null === $progress || ActionProgress::Abandoned === $progress) {
                continue;
            }
            ++$followed;
            $verified += ActionProgress::Verified === $progress ? 1 : 0;
            $documented += array_any($this->plans->proofsOf($action->id()), static fn (ActionProof $proof): bool => !Day::of($proof->addedAt())->isAfter($period->to)) ? 1 : 0;
        }

        return [
            CollectiveMeasure::ActionsFollowed->value => $followed,
            CollectiveMeasure::ActionsDocumented->value => $documented,
            CollectiveMeasure::ActionsVerified->value => $verified,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function countNeeds(Organisation $organisation, ReportPeriod $period): array
    {
        $needs = array_fill_keys(array_column(CollectiveMeasure::of(SharedIndicator::CollectiveNeeds), 'value'), 0);
        foreach ($this->requests($organisation, $period) as $request) {
            ++$needs[match ($request->deliverable()) {
                DeliverableKind::Guide => CollectiveMeasure::NeedGuide->value,
                DeliverableKind::Template => CollectiveMeasure::NeedTemplate->value,
                DeliverableKind::Recommendation => CollectiveMeasure::NeedRecommendation->value,
                DeliverableKind::FictitiousExercise => CollectiveMeasure::NeedFictitiousExercise->value,
            }];
        }

        return $needs;
    }

    /**
     * @return list<ExpertiseRequest>
     */
    private function requests(Organisation $organisation, ReportPeriod $period): array
    {
        return array_values(array_filter($this->expertise->ofOrganisation($organisation->id()), static fn (ExpertiseRequest $request): bool => $period->contains($request->submittedAt())));
    }
}
