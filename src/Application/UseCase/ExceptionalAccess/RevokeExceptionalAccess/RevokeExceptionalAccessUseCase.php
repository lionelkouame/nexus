<?php

declare(strict_types=1);

namespace App\Application\UseCase\ExceptionalAccess\RevokeExceptionalAccess;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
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
use App\Domain\ValueObject\Mandate\Power;

/**
 * Ends an exceptional access before its end time: its beneficiary, or any platform administrator.
 *
 * @implements UseCaseInterface<RevokeExceptionalAccessRequest, RevokeExceptionalAccessResponse>
 */
final readonly class RevokeExceptionalAccessUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private CompetentAuthority $authority,
        private ExceptionalAccessRepositoryInterface $exceptionalAccesses,
        private DecisionRecordRepositoryInterface $decisions,
        private TransactionInterface $transaction,
        private ExceptionalAccessPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RevokeExceptionalAccessRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ExceptionalAccessNotFoundException
     * @throws InvalidExceptionalAccessException
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): RevokeExceptionalAccessResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $access = $this->exceptionalAccesses->get(ExceptionalAccessId::make($request->accessId, $this->idValidator));
        } catch (InvalidValueException) {
            throw ExceptionalAccessNotFoundException::withId($request->accessId);
        }
        if (!$this->accessControl->actsAsPlatformAdmin($actor) && !$actor->id()->equals($access->beneficiaryId()) && !$this->authority->holds($actor, $access->structureId(), Power::ApproveExceptionalAccess)) {
            throw ActionNotAllowedException::exceptionalAccessesNotVisible();
        }
        $now = $this->clock->now();
        $access->revoke($actor->id(), $now);
        $record = DecisionRecord::exceptionalAccess(DecisionRecordId::make($this->idGenerator->generate()), DecisionKind::ExceptionalAccessRevoked, $access, $actor->id(), $now);
        $this->transaction->run(function () use ($access, $record): void {
            $this->exceptionalAccesses->save($access);
            $this->decisions->add($record);
        });

        return new RevokeExceptionalAccessResponse($this->presenter->present($access));
    }
}
