<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\ResetDemoGame;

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
use App\Domain\Port\Repository\DemoGameRepositoryInterface;

/**
 * Those who manage a demonstration put it back to its first day. Only the game is erased: its guests
 * keep their access.
 *
 * @implements UseCaseInterface<ResetDemoGameRequest, ResetDemoGameResponse>
 */
final readonly class ResetDemoGameUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private DemoAccess $access,
        private DemoGameRepositoryInterface $games,
        private DemoPresenter $presenter,
    ) {}

    /**
     * @param ResetDemoGameRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ComponentClosedException
     * @throws DemoGameNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): ResetDemoGameResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $game = $this->access->managed($actor, $request->gameId);
        $game->reset();
        $this->games->save($game);

        return new ResetDemoGameResponse($this->presenter->board($actor, $game));
    }
}
