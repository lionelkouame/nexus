<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\GetExpertiseRequest;

use App\Application\Service\Expertise\ExpertiseAccess;
use App\Application\Service\Expertise\ExpertisePresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Expertise\ExpertiseRequestNotFoundException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Skill\SkillNotFoundException;

/**
 * One request, as its reader may see it.
 *
 * @implements UseCaseInterface<GetExpertiseRequestRequest, GetExpertiseRequestResponse>
 */
final readonly class GetExpertiseRequestUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private ExpertiseAccess $access,
        private ExpertisePresenter $presenter,
    ) {}

    /**
     * @param GetExpertiseRequestRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ExpertiseRequestNotFoundException
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     * @throws SkillNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): GetExpertiseRequestResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        return new GetExpertiseRequestResponse($this->presenter->details($actor, $this->access->load($actor, $request->requestId)));
    }
}
