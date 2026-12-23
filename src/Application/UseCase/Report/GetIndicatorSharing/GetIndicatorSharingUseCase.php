<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\GetIndicatorSharing;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Report\IndicatorSharingPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;

/**
 * What an organisation shares with its association and with International, for its representatives.
 *
 * @implements UseCaseInterface<GetIndicatorSharingRequest, GetIndicatorSharingResponse>
 */
final readonly class GetIndicatorSharingUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private IndicatorSharingPresenter $presenter,
    ) {}

    /**
     * @param GetIndicatorSharingRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): GetIndicatorSharingResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->space($actor, $request->organisationId);
        if (!$this->access->represents($actor, $organisation)) {
            throw ActionNotAllowedException::representativesOnly();
        }

        return new GetIndicatorSharingResponse($this->presenter->of($organisation));
    }
}
