<?php

declare(strict_types=1);

namespace App\Application\UseCase\Membership\ListMyMemberships;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\MembershipPresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Repository\MembershipRepositoryInterface;

/**
 * The memberships of the signed-in account, whatever their status.
 *
 * @implements UseCaseInterface<ListMyMembershipsRequest, ListMyMembershipsResponse>
 */
final readonly class ListMyMembershipsUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private MembershipRepositoryInterface $memberships,
        private MembershipPresenter $presenter,
    ) {}

    /**
     * @param ListMyMembershipsRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListMyMembershipsResponse
    {
        $actor = $this->accessControl->actor($request->actorId);

        return new ListMyMembershipsResponse($this->presenter->presentAll($this->memberships->ofAccount($actor->id())));
    }
}
