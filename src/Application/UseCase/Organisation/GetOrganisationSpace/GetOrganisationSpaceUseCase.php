<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\GetOrganisationSpace;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Organisation\OrganisationPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;

/**
 * The private space of an organisation, for the people who hold an access in force to it. For
 * anyone else, administrators and International included, it does not exist.
 *
 * @implements UseCaseInterface<GetOrganisationSpaceRequest, GetOrganisationSpaceResponse>
 */
final readonly class GetOrganisationSpaceUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private OrganisationPresenter $presenter,
    ) {}

    /**
     * @param GetOrganisationSpaceRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): GetOrganisationSpaceResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->space($actor, $request->organisationId);
        $access = $this->access->accessInForce($actor, $organisation) ?? throw OrganisationNotFoundException::withId($request->organisationId);

        return new GetOrganisationSpaceResponse($this->presenter->space($actor, $organisation, $access));
    }
}
