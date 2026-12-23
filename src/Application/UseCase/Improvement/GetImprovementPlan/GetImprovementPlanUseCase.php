<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\GetImprovementPlan;

use App\Application\Service\Improvement\PlanPresenter;
use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;

/**
 * The improvement plan, in the private space of an organisation: all of it for its representatives,
 * the actions they are in charge of for the others.
 *
 * @implements UseCaseInterface<GetImprovementPlanRequest, GetImprovementPlanResponse>
 */
final readonly class GetImprovementPlanUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private PlanPresenter $presenter,
    ) {}

    /**
     * @param GetImprovementPlanRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): GetImprovementPlanResponse
    {
        $actor = $this->accessControl->actor($request->actorId);

        return new GetImprovementPlanResponse($this->presenter->plan($actor, $this->access->space($actor, $request->organisationId)));
    }
}
