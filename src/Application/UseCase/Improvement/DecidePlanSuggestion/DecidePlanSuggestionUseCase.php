<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\DecidePlanSuggestion;

use App\Application\Service\Improvement\PlanAccess;
use App\Application\Service\Improvement\PlanJournal;
use App\Application\Service\Improvement\PlanPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\PlanAction;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\Improvement\PlanSuggestionNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;

/**
 * A representative marks a suggestion as consulted, or accepts, postpones, refuses or withdraws it.
 * Accepting opens an action, with someone in charge and the proof expected; a due date is
 * optional. Nothing else opens an action.
 *
 * @implements UseCaseInterface<DecidePlanSuggestionRequest, DecidePlanSuggestionResponse>
 */
final readonly class DecidePlanSuggestionUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private PlanAccess $planAccess,
        private PlanJournal $journal,
        private PlanPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param DecidePlanSuggestionRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws PlanSuggestionNotFoundException
     * @throws OrganisationNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): DecidePlanSuggestionResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $suggestion = $this->planAccess->suggestion($actor, $request->suggestionId);
        $reason = self::text($request->reason);
        $now = $this->clock->now();
        $action = null;
        switch ($request->decision) {
            case 'consult':
                $suggestion->consult();
                $kind = PlanEventKind::SuggestionConsulted;
                break;
            case 'accept':
                $suggestion->accept($reason);
                if ('' === trim($request->expectedProof ?? '')) {
                    throw InvalidPlanException::expectedProofRequired();
                }
                $action = new PlanAction(
                    PlanActionId::make($this->idGenerator->generate()),
                    $suggestion->organisationId(),
                    $suggestion->id(),
                    $suggestion->title(),
                    $this->planAccess->responsible($suggestion->organisationId(), $request->responsible, $now),
                    null === $request->dueOn || '' === $request->dueOn ? null : new Day($request->dueOn),
                    new Label($request->expectedProof ?? ''),
                    '' === trim($request->relatedItem ?? '') ? null : new Label($request->relatedItem ?? ''),
                    $actor->id(),
                    $now,
                );
                $kind = PlanEventKind::SuggestionAccepted;
                break;
            case 'postpone':
                if (null === $request->reviewOn || '' === $request->reviewOn) {
                    throw InvalidPlanException::reviewDateRequired();
                }
                $suggestion->postpone($reason ?? throw InvalidPlanException::reasonRequired(), new Day($request->reviewOn), $now);
                $kind = PlanEventKind::SuggestionPostponed;
                break;
            case 'refuse':
                $suggestion->refuse($reason ?? throw InvalidPlanException::reasonRequired());
                $kind = PlanEventKind::SuggestionRefused;
                break;
            case 'withdraw':
                $suggestion->withdraw($reason ?? throw InvalidPlanException::reasonRequired());
                $kind = PlanEventKind::SuggestionWithdrawn;
                break;
            default:
                throw new InvalidValueException('The decision must be consult, accept, postpone, refuse or withdraw.');
        }
        $this->journal->suggestion($suggestion, $kind, $reason, $actor->id(), $now, $action);

        return new DecidePlanSuggestionResponse($this->presenter->suggestion($suggestion));
    }

    /**
     * @throws InvalidValueException
     */
    private static function text(?string $value): ?Text
    {
        return null === $value || '' === trim($value) ? null : new Text($value, 2000);
    }
}
