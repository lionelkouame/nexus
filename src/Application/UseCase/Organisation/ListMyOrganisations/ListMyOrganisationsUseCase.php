<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\ListMyOrganisations;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ReadModel\Organisation\MyOrganisation;

/**
 * The accesses to the spaces of organisations that the person holds, or that wait for their
 * acceptance or for the association. Refused, revoked and expired ones are left out.
 *
 * @implements UseCaseInterface<ListMyOrganisationsRequest, ListMyOrganisationsResponse>
 */
final readonly class ListMyOrganisationsUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationRepositoryInterface $organisations,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ListMyOrganisationsRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListMyOrganisationsResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $now = $this->clock->now();
        $mine = [];
        foreach ($this->organisations->accessesOfAccount($actor->id()) as $access) {
            if (!$access->isOpenAt($now)) {
                continue;
            }
            $organisation = $this->organisations->get($access->organisationId());
            $mine[] = new MyOrganisation($access->id()->value(), $organisation->id()->value(), $organisation->name()->value(), $organisation->status()->value, $access->role()->value, $access->statusAt($now), $access->endsOn()->value(), $organisation->isAdmitted() && $access->isInForceAt($now));
        }

        return new ListMyOrganisationsResponse($mine);
    }
}
