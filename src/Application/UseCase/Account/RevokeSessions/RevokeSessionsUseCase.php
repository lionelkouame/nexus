<?php

declare(strict_types=1);

namespace App\Application\UseCase\Account\RevokeSessions;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Exception\Account\AccountAlreadyExistsException;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\ReadModel\Account\AccountDetails;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Decision\DecisionRecordId;

/**
 * Remote sign-out: closes every open session of an account. A person closes their own sessions
 * (lost device, shared computer); a platform administrator closes those of any account. Open
 * sessions are refused at their next request. The decision is kept in the account history.
 *
 * @implements UseCaseInterface<RevokeSessionsRequest, RevokeSessionsResponse>
 */
final readonly class RevokeSessionsUseCase implements UseCaseInterface
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private AccessControl $accessControl,
        private DecisionRecordRepositoryInterface $decisions,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RevokeSessionsRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws AccountNotFoundException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): RevokeSessionsResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        if ($actor->id()->value() === $request->accountId) {
            $account = $actor;
        } else {
            $this->accessControl->platformAdmin($request->actorId);
            try {
                $account = $this->accounts->get(AccountId::make($request->accountId));
            } catch (InvalidValueException) {
                throw AccountNotFoundException::withId($request->accountId);
            }
        }

        $account->revokeSessions();
        $record = DecisionRecord::sessionsRevoked(DecisionRecordId::make($this->idGenerator->generate()), $account->id(), $actor->id(), $this->clock->now());
        try {
            $this->transaction->run(function () use ($account, $record): void {
                $this->accounts->save($account);
                $this->decisions->add($record);
            });
        } catch (AccountAlreadyExistsException) {
            throw new \LogicException('An existing account cannot conflict with itself.');
        }

        return new RevokeSessionsResponse(AccountDetails::fromAccount($account));
    }
}
