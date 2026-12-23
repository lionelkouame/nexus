<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\ListOrganisationExpertise;

use App\Application\Service\Expertise\ExpertisePresenter;
use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;

/**
 * The requests of an organisation, for its representatives.
 *
 * @implements UseCaseInterface<ListOrganisationExpertiseRequest, ListOrganisationExpertiseResponse>
 */
final readonly class ListOrganisationExpertiseUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private ExpertiseRepositoryInterface $expertise,
        private ExpertisePresenter $presenter,
    ) {}

    /**
     * @param ListOrganisationExpertiseRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListOrganisationExpertiseResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->space($actor, $request->organisationId);
        if (!$this->access->represents($actor, $organisation)) {
            throw ActionNotAllowedException::representativesOnly();
        }
        $summaries = [];
        foreach ($this->expertise->ofOrganisation($organisation->id()) as $expertise) {
            $summaries[] = $this->presenter->summary($expertise, true);
        }

        return new ListOrganisationExpertiseResponse($summaries);
    }
}
