<?php

declare(strict_types=1);

namespace App\Application\UseCase\Decision\ListAccountDecisions;

use App\Application\Service\Decision\DecisionRecordPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;

/**
 * Every decision about an account, for the person concerned and the platform administrators.
 *
 * @implements UseCaseInterface<ListAccountDecisionsRequest, ListAccountDecisionsResponse>
 */
final readonly class ListAccountDecisionsUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private AccountRepositoryInterface $accounts,
        private DecisionRecordRepositoryInterface $decisions,
        private DecisionRecordPresenter $presenter,
        private IdValidatorInterface $idValidator,
    ) {}

    /**
     * @param ListAccountDecisionsRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListAccountDecisionsResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $account = $this->accounts->get(AccountId::make($request->accountId, $this->idValidator));
        } catch (InvalidValueException) {
            throw AccountNotFoundException::withId($request->accountId);
        }
        if (!$account->id()->equals($actor->id())) {
            $this->accessControl->platformAdmin($request->actorId);
        }

        return new ListAccountDecisionsResponse($this->presenter->presentAll($this->decisions->ofAccount($account->id())));
    }
}
