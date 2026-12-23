<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\GetPlanReport;

use App\Application\Service\Improvement\ActionHistory;
use App\Application\Service\Improvement\PlanEvolution;
use App\Application\Service\Improvement\PlanEvolutions;
use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\ActionProof;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanEvent;
use App\Domain\Entity\PlanReview;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Improvement\InvalidReportPeriodException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\ReadModel\Improvement\PlanMeasures;
use App\Domain\ReadModel\Improvement\PlanReport;
use App\Domain\ReadModel\Improvement\PlanReportAction;
use App\Domain\ValueObject\Improvement\ActionProgress;
use App\Domain\ValueObject\Improvement\ReportPeriod;
use App\Domain\ValueObject\Shared\Day;

/**
 * The private report of an organisation, for its representatives only. Without a period, it is
 * about the current month. Everything comes from the plan: nothing is entered, and nobody else is
 * told that it was read.
 *
 * @implements UseCaseInterface<GetPlanReportRequest, GetPlanReportResponse>
 */
final readonly class GetPlanReportUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private ImprovementPlanRepositoryInterface $plans,
        private PlanEvolutions $evolutions,
        private AccountRepositoryInterface $accounts,
        private ClockInterface $clock,
    ) {}

    /**
     * @param GetPlanReportRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws InvalidReportPeriodException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): GetPlanReportResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->space($actor, $request->organisationId);
        if (!$this->access->represents($actor, $organisation)) {
            throw ActionNotAllowedException::representativesOnly();
        }
        $now = $this->clock->now();
        $today = Day::of($now);
        $period = new ReportPeriod(
            null === $request->from || '' === $request->from ? new Day($now->format('Y-m-01')) : new Day($request->from),
            null === $request->to || '' === $request->to ? $today : new Day($request->to),
            $today,
        );
        $events = $this->plans->eventsOf($organisation->id());
        $history = new ActionHistory($events);
        $all = $this->plans->actionsOf($organisation->id());
        $actions = [];
        foreach ($all as $action) {
            $progress = $history->progressOn($action, $period->to);
            if (null !== $progress) {
                $actions[] = new PlanReportAction(
                    $action->title()->value(),
                    $this->accounts->get($action->responsibleId())->displayName()->value(),
                    $progress->value,
                    $history->dueDateOn($action, $period->to)?->value(),
                    $history->wasPostponedOn($action, $period->to),
                    $action->expectedProof()->value(),
                    \count(array_filter($this->plans->proofsOf($action->id()), static fn (ActionProof $proof): bool => !Day::of($proof->addedAt())->isAfter($period->to))),
                );
            }
        }
        $decided = array_count_values(array_map(static fn (PlanEvent $event): string => $event->kind()->value, array_filter($events, static fn (PlanEvent $event): bool => $period->contains($event->occurredAt()))));
        $reviews = array_filter($this->plans->reviewsOf($organisation->id()), static fn (PlanReview $review): bool => null !== $review->nextReviewOn());
        $late = \count(array_filter($reviews, static fn (PlanReview $review): bool => $review->isOverdueAt($now)));
        $suggestions = $this->plans->suggestionsOf($organisation->id());

        return new GetPlanReportResponse(new PlanReport(
            $organisation->id()->value(),
            $organisation->name()->value(),
            $period->from->value(),
            $period->to->value(),
            $now,
            self::measures($all, $history, $period->to),
            self::measures($all, $history, $period->dayBefore()),
            $decided,
            $actions,
            \count($reviews) - $late,
            $late,
            \count(array_filter($suggestions, fn (PlanSuggestion $suggestion): bool => array_any($this->evolutions->of($suggestion), static fn (PlanEvolution $evolution): bool => $evolution->pending))),
            \count(array_filter($suggestions, static fn (PlanSuggestion $suggestion): bool => $suggestion->status()->isDecidable())),
        ));
    }

    /**
     * @param list<PlanAction> $actions
     */
    private static function measures(array $actions, ActionHistory $history, Day $day): PlanMeasures
    {
        $counts = array_fill_keys(array_column(ActionProgress::cases(), 'value'), 0);
        $postponed = 0;
        foreach ($actions as $action) {
            $progress = $history->progressOn($action, $day);
            if (null === $progress) {
                continue;
            }
            ++$counts[$progress->value];
            if (!$progress->isDone() && ActionProgress::Abandoned !== $progress && $history->wasPostponedOn($action, $day)) {
                ++$postponed;
            }
        }

        return new PlanMeasures($day->value(), $counts['verified'], $counts['declared'], $counts['open_on_time'], $counts['open_late'], $counts['open_without_due_date'], $counts['abandoned'], $postponed);
    }
}
