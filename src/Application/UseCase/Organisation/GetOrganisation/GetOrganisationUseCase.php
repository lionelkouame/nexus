<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\GetOrganisation;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Organisation\OrganisationPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;

/**
 * The administrative record of an organisation. It says nothing of the content of its space.
 *
 * @implements UseCaseInterface<GetOrganisationRequest, GetOrganisationResponse>
 */
final readonly class GetOrganisationUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private OrganisationPresenter $presenter,
    ) {}

    /**
     * @param GetOrganisationRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): GetOrganisationResponse
    {
        $actor = $this->accessControl->actor($request->actorId);

        return new GetOrganisationResponse($this->presenter->record($actor, $this->access->record($actor, $request->organisationId)));
    }
}
