<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\AdvancePlanAction;

use App\Application\Service\Improvement\PlanAccess;
use App\Application\Service\Improvement\PlanJournal;
use App\Application\Service\Improvement\PlanPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\ActionProof;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\Improvement\PlanActionNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Text;

/**
 * Moves an action of the plan forward. The person in charge or a representative starts it and
 * declares it done. Only a representative verifies it, on a proof and never their own declaration,
 * closes it, reopens it, moves its due date or puts someone else in charge.
 *
 * @implements UseCaseInterface<AdvancePlanActionRequest, AdvancePlanActionResponse>
 */
final readonly class AdvancePlanActionUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private PlanAccess $planAccess,
        private ImprovementPlanRepositoryInterface $plans,
        private PlanJournal $journal,
        private PlanPresenter $presenter,
        private ClockInterface $clock,
    ) {}

    /**
     * @param AdvancePlanActionRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws PlanActionNotFoundException
     * @throws OrganisationNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): AdvancePlanActionResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $action = $this->planAccess->action($actor, $request->actionId);
        if (!\in_array($request->step, ['start', 'declare'], true)) {
            $this->planAccess->requireRepresentative($actor, $action);
        }
        $reason = self::text($request->reason);
        $now = $this->clock->now();
        switch ($request->step) {
            case 'start':
                $action->start();
                $kind = PlanEventKind::ActionStarted;
                break;
            case 'declare':
                $action->declareDone($actor->id());
                $kind = PlanEventKind::ActionDeclared;
                break;
            case 'verify':
                $action->verify($actor->id(), array_any($this->plans->proofsOf($action->id()), static fn (ActionProof $proof): bool => $proof->round() === $action->round()));
                $kind = PlanEventKind::ActionVerified;
                break;
            case 'close':
                $action->close($reason);
                $kind = PlanEventKind::ActionClosed;
                break;
            case 'reopen':
                $reason ??= throw InvalidPlanException::reasonRequired();
                $action->reopen();
                $kind = PlanEventKind::ActionReopened;
                break;
            case 'reschedule':
                $reason ??= throw InvalidPlanException::reasonRequired();
                $action->reschedule(new Day($request->dueOn ?? ''), $now);
                $kind = PlanEventKind::ActionRescheduled;
                break;
            case 'reassign':
                $action->reassign($this->planAccess->responsible($action->organisationId(), $request->responsible, $now));
                $kind = PlanEventKind::ActionReassigned;
                break;
            default:
                throw new InvalidValueException('The step must be start, declare, verify, close, reopen, reschedule or reassign.');
        }
        $this->journal->action($action, $kind, $reason, $actor->id(), $now);

        return new AdvancePlanActionResponse($this->presenter->action($action));
    }

    /**
     * @throws InvalidValueException
     */
    private static function text(?string $value): ?Text
    {
        return null === $value || '' === trim($value) ? null : new Text($value, 2000);
    }
}
