<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\GetSource;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Watch\WatchedSourcePresenter;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Watch\WatchedSourceNotFoundException;
use App\Domain\ValueObject\Habilitation\HabilitationRole;

/**
 * A watched source, as its reader may see it.
 *
 * @implements UseCaseInterface<GetSourceRequest, GetSourceResponse>
 */
final readonly class GetSourceUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private WatchedSourcePresenter $presenter,
    ) {}

    /**
     * @param GetSourceRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws WatchedSourceNotFoundException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): GetSourceResponse
    {
        $actor = $this->accessControl->actor($request->actorId);

        return new GetSourceResponse($this->presenter->present($actor, $this->presenter->load($actor, $request->sourceId, HabilitationRole::Member)));
    }
}
