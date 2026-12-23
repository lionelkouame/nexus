<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\SchedulePlanReview;

use App\Application\Service\Improvement\PlanJournal;
use App\Application\Service\Improvement\PlanPresenter;
use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\PlanReview;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Improvement\PlanReviewId;
use App\Domain\ValueObject\Improvement\PlanReviewKind;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;

/**
 * A representative plans the review of a document, an exercise or an exercise review.
 *
 * @implements UseCaseInterface<SchedulePlanReviewRequest, SchedulePlanReviewResponse>
 */
final readonly class SchedulePlanReviewUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private PlanJournal $journal,
        private PlanPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param SchedulePlanReviewRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): SchedulePlanReviewResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->space($actor, $request->organisationId);
        if (!$this->access->represents($actor, $organisation)) {
            throw ActionNotAllowedException::representativesOnly();
        }
        $now = $this->clock->now();
        $review = new PlanReview(
            PlanReviewId::make($this->idGenerator->generate()),
            $organisation->id(),
            PlanReviewKind::tryFrom($request->kind) ?? throw new InvalidValueException('Unknown kind of review.'),
            new Label($request->title),
            null === $request->lastReviewedOn || '' === $request->lastReviewedOn ? null : new Day($request->lastReviewedOn),
            new Day($request->nextReviewOn),
            $actor->id(),
            $now,
        );
        $this->journal->review($review, PlanEventKind::ReviewScheduled, null, $actor->id(), $now);

        return new SchedulePlanReviewResponse($this->presenter->review($review));
    }
}
