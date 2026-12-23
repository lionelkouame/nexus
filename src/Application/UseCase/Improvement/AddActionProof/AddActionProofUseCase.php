<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\AddActionProof;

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
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\ValueObject\Improvement\ActionProofId;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;

/**
 * The person in charge or a representative adds the reference of a proof to an action. It proves
 * nothing until a representative has verified it.
 *
 * @implements UseCaseInterface<AddActionProofRequest, AddActionProofResponse>
 */
final readonly class AddActionProofUseCase implements UseCaseInterface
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
     * @param AddActionProofRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws PlanActionNotFoundException
     * @throws OrganisationNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): AddActionProofResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $action = $this->planAccess->action($actor, $request->actionId);
        $action->requireNotClosed();
        $now = $this->clock->now();
        $reference = new Label($request->reference);
        $proof = new ActionProof(ActionProofId::make($this->idGenerator->generate()), $action->id(), $action->round(), $reference, $actor->id(), $now);
        $this->journal->action($action, PlanEventKind::ActionProofAdded, new Text($reference->value()), $actor->id(), $now, $proof);

        return new AddActionProofResponse($this->presenter->action($action));
    }
}
