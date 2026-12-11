<?php

declare(strict_types=1);

namespace App\Application\UseCase\ExceptionalAccess\RequestExceptionalAccess;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\ExceptionalAccessPresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\ExceptionalAccess\InvalidExceptionalAccessException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ValueObject\Decision\DecisionKind;
use App\Domain\ValueObject\Decision\DecisionRecordId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * A platform administrator, who has no right on a structure's content, asks for a time-limited
 * access to it, with a justification. Nothing opens before another administrator approves it.
 * The person asking must sign in with a second factor.
 *
 * @implements UseCaseInterface<RequestExceptionalAccessRequest, RequestExceptionalAccessResponse>
 */
final readonly class RequestExceptionalAccessUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private StructureRepositoryInterface $structures,
        private HabilitationRepositoryInterface $habilitations,
        private ExceptionalAccessRepositoryInterface $exceptionalAccesses,
        private DecisionRecordRepositoryInterface $decisions,
        private TransactionInterface $transaction,
        private ExceptionalAccessPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RequestExceptionalAccessRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws InvalidExceptionalAccessException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): RequestExceptionalAccessResponse
    {
        $actor = $this->accessControl->platformAdmin($request->actorId);
        if (!$actor->hasSecondFactor()) {
            throw ActionNotAllowedException::secondFactorRequired();
        }
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $role = HabilitationRole::tryFrom($request->role) ?? throw InvalidExceptionalAccessException::role();
        if (true === $this->habilitations->find($actor->id(), $structure->id())?->role()->includes($role)) {
            throw InvalidExceptionalAccessException::alreadyHabilitated();
        }
        try {
            $justification = new Text($request->justification, 2000);
        } catch (InvalidValueException) {
            throw InvalidExceptionalAccessException::justification();
        }

        $now = $this->clock->now();
        $access = ExceptionalAccess::request(ExceptionalAccessId::make($this->idGenerator->generate()), $actor->id(), $structure->id(), $role, $justification, $request->hours, $now);
        $record = DecisionRecord::exceptionalAccess(DecisionRecordId::make($this->idGenerator->generate()), DecisionKind::ExceptionalAccessRequested, $access, $actor->id(), $now);
        $this->transaction->run(function () use ($access, $record): void {
            $this->exceptionalAccesses->save($access);
            $this->decisions->add($record);
        });

        return new RequestExceptionalAccessResponse($this->presenter->present($access));
    }
}
