<?php

declare(strict_types=1);

namespace App\Application\UseCase\ExceptionalAccess\DecideExceptionalAccess;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\ExceptionalAccessPresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\ExceptionalAccess\ExceptionalAccessNotFoundException;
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
use App\Domain\ValueObject\Decision\DecisionKind;
use App\Domain\ValueObject\Decision\DecisionRecordId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;

/**
 * Another platform administrator than the one who asked approves or rejects an exceptional
 * access, before it opens. They also sign in with a second factor.
 *
 * @implements UseCaseInterface<DecideExceptionalAccessRequest, DecideExceptionalAccessResponse>
 */
final readonly class DecideExceptionalAccessUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private ExceptionalAccessRepositoryInterface $exceptionalAccesses,
        private DecisionRecordRepositoryInterface $decisions,
        private TransactionInterface $transaction,
        private ExceptionalAccessPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param DecideExceptionalAccessRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ExceptionalAccessNotFoundException
     * @throws InvalidExceptionalAccessException
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): DecideExceptionalAccessResponse
    {
        $actor = $this->accessControl->platformAdmin($request->actorId);
        if (!$actor->hasSecondFactor()) {
            throw ActionNotAllowedException::secondFactorRequired();
        }
        try {
            $access = $this->exceptionalAccesses->get(ExceptionalAccessId::make($request->accessId, $this->idValidator));
        } catch (InvalidValueException) {
            throw ExceptionalAccessNotFoundException::withId($request->accessId);
        }
        $now = $this->clock->now();
        if ($request->approve) {
            $access->approve($actor->id(), $now);
        } else {
            $access->reject($actor->id(), $now);
        }
        $kind = $request->approve ? DecisionKind::ExceptionalAccessApproved : DecisionKind::ExceptionalAccessRejected;
        $record = DecisionRecord::exceptionalAccess(DecisionRecordId::make($this->idGenerator->generate()), $kind, $access, $actor->id(), $now);
        $this->transaction->run(function () use ($access, $record): void {
            $this->exceptionalAccesses->save($access);
            $this->decisions->add($record);
        });

        return new DecideExceptionalAccessResponse($this->presenter->present($access));
    }
}
