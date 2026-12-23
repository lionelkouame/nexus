<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\ReexamineSuggestion;

use App\Application\Service\Improvement\PlanAccess;
use App\Application\Service\Improvement\PlanEvolution;
use App\Application\Service\Improvement\PlanEvolutions;
use App\Application\Service\Improvement\PlanJournal;
use App\Application\Service\Improvement\PlanPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanReexamination;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\Improvement\PlanSuggestionNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\ValueObject\Improvement\EvolutionKind;
use App\Domain\ValueObject\Improvement\PlanActionStatus;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Improvement\PlanReexaminationId;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Improvement\ReexaminationOutcome;
use App\Domain\ValueObject\Improvement\SuggestionBasis;
use App\Domain\ValueObject\Improvement\SuggestionFinding;
use App\Domain\ValueObject\Improvement\SuggestionNature;
use App\Domain\ValueObject\Improvement\SuggestionOrigin;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Text;

/**
 * A representative decides what an evolution of the reference changes for their organisation:
 * nothing, decide later, reopen the completed action, or replace the suggestion and its action by a
 * new suggestion on the reference now in use, still to be decided. The last two need a confirmed
 * evolution. The history and the proofs are kept.
 *
 * @implements UseCaseInterface<ReexamineSuggestionRequest, ReexamineSuggestionResponse>
 */
final readonly class ReexamineSuggestionUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private PlanAccess $planAccess,
        private PlanEvolutions $evolutions,
        private ImprovementPlanRepositoryInterface $plans,
        private PlanJournal $journal,
        private PlanPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ReexamineSuggestionRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws PlanSuggestionNotFoundException
     * @throws OrganisationNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ReexamineSuggestionResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $suggestion = $this->planAccess->suggestion($actor, $request->suggestionId);
        $evolution = $this->evolutions->pending($suggestion, $request->changeId, $request->evolution);
        $outcome = ReexaminationOutcome::tryFrom($request->outcome) ?? throw new InvalidValueException('The outcome must be keep, postpone, reopen or replace.');
        if ('' === trim($request->reason)) {
            throw InvalidPlanException::reasonRequired();
        }
        $reason = new Text($request->reason, 2000);
        $now = $this->clock->now();
        $reexamination = new PlanReexamination(
            PlanReexaminationId::make($this->idGenerator->generate()),
            $suggestion->organisationId(),
            $suggestion->id(),
            $evolution->change->id(),
            $evolution->kind,
            $outcome,
            $reason,
            null === $request->reviewOn || '' === $request->reviewOn ? null : new Day($request->reviewOn),
            $actor->id(),
            $now,
        );
        $changed = match ($outcome) {
            ReexaminationOutcome::Keep, ReexaminationOutcome::Postpone => [],
            ReexaminationOutcome::Reopen => $this->reopen($suggestion, $evolution),
            ReexaminationOutcome::Replace => $this->replace($suggestion, $evolution, $reexamination),
        };
        $this->journal->reexamination($reexamination, $changed);

        return new ReexamineSuggestionResponse($this->presenter->suggestion($suggestion));
    }

    /**
     * @return list<array{PlanAction, PlanEventKind}>
     *
     * @throws InvalidPlanException
     */
    private function reopen(PlanSuggestion $suggestion, PlanEvolution $evolution): array
    {
        if (!$evolution->kind->isConfirmed()) {
            throw InvalidPlanException::unconfirmedEvolution();
        }
        $action = $this->plans->findActionOf($suggestion->id());
        if (null === $action || $action->status()->isPending()) {
            throw InvalidPlanException::nothingToReopen();
        }
        $action->reopen();

        return [[$action, PlanEventKind::ActionReopened]];
    }

    /**
     * @return list<array{PlanAction|PlanSuggestion, PlanEventKind}>
     *
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    private function replace(PlanSuggestion $suggestion, PlanEvolution $evolution, PlanReexamination $decision): array
    {
        if (!$evolution->kind->isConfirmed()) {
            throw InvalidPlanException::unconfirmedEvolution();
        }
        if (EvolutionKind::Replaced !== $evolution->kind) {
            throw InvalidPlanException::noReplacement();
        }
        $changed = [];
        $action = $this->plans->findActionOf($suggestion->id());
        if (null !== $action && PlanActionStatus::Closed !== $action->status()) {
            $action->close($decision->reason());
            $changed[] = [$action, PlanEventKind::ActionClosed];
        }
        if ($suggestion->status()->isDecidable()) {
            $suggestion->withdraw($decision->reason());
            $changed[] = [$suggestion, PlanEventKind::SuggestionWithdrawn];
        }
        $change = $evolution->change;
        $changed[] = [new PlanSuggestion(
            PlanSuggestionId::make($this->idGenerator->generate()),
            $suggestion->organisationId(),
            SuggestionOrigin::Organisation,
            $suggestion->title(),
            $suggestion->content(),
            new SuggestionBasis(SuggestionNature::InsufficientInformation, SuggestionFinding::ToVerify, $change->reference(), $change->dates()->publishedOn, $change->id(), $suggestion->lessonId(), null, $change->limits(), $decision->reason()),
            $decision->decidedBy(),
            $decision->decidedAt(),
        ), PlanEventKind::SuggestionReceived];

        return $changed;
    }
}
