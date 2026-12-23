<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\GetDemoGame;

use App\Application\Service\Demonstration\DemoAccess;
use App\Application\Service\Demonstration\DemoPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Activation\ComponentClosedException;
use App\Domain\Exception\Demonstration\DemoGameNotFoundException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;

/**
 * A demonstration as it stands, for those who manage it and its guests.
 *
 * @implements UseCaseInterface<GetDemoGameRequest, GetDemoGameResponse>
 */
final readonly class GetDemoGameUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private DemoAccess $access,
        private DemoPresenter $presenter,
    ) {}

    /**
     * @param GetDemoGameRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ComponentClosedException
     * @throws DemoGameNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): GetDemoGameResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        return new GetDemoGameResponse($this->presenter->board($actor, $this->access->played($actor, $request->gameId)));
    }
}
