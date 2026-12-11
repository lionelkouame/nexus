<?php

declare(strict_types=1);

namespace App\Application\UseCase\ExceptionalAccess\ListExceptionalAccesses;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\ExceptionalAccessPresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\ReadModel\ExceptionalAccess\ExceptionalAccessList;

/**
 * Every exceptional access, with its decision and the trace of its uses: platform administrators.
 *
 * @implements UseCaseInterface<ListExceptionalAccessesRequest, ListExceptionalAccessesResponse>
 */
final readonly class ListExceptionalAccessesUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private ExceptionalAccessRepositoryInterface $exceptionalAccesses,
        private ExceptionalAccessPresenter $presenter,
    ) {}

    /**
     * @param ListExceptionalAccessesRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListExceptionalAccessesResponse
    {
        $this->accessControl->platformAdmin($request->actorId);

        return new ListExceptionalAccessesResponse(new ExceptionalAccessList(array_map($this->presenter->present(...), $this->exceptionalAccesses->all())));
    }
}
