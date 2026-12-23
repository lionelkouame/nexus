<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\RecordPlanReview;

use App\Application\Service\Improvement\PlanAccess;
use App\Application\Service\Improvement\PlanJournal;
use App\Application\Service\Improvement\PlanPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\Improvement\PlanReviewNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Text;

/**
 * A representative notes the result of a review made today, what follows and the next one if there
 * is one.
 *
 * @implements UseCaseInterface<RecordPlanReviewRequest, RecordPlanReviewResponse>
 */
final readonly class RecordPlanReviewUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private PlanAccess $planAccess,
        private PlanJournal $journal,
        private PlanPresenter $presenter,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RecordPlanReviewRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws PlanReviewNotFoundException
     * @throws OrganisationNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): RecordPlanReviewResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $review = $this->planAccess->review($actor, $request->reviewId);
        $now = $this->clock->now();
        $outcome = new Text($request->outcome, 2000);
        $review->record(
            $outcome,
            null === $request->followUp || '' === trim($request->followUp) ? null : new Text($request->followUp, 2000),
            null === $request->nextReviewOn || '' === $request->nextReviewOn ? null : new Day($request->nextReviewOn),
            $now,
        );
        $this->journal->review($review, PlanEventKind::ReviewRecorded, $outcome, $actor->id(), $now);

        return new RecordPlanReviewResponse($this->presenter->review($review));
    }
}
