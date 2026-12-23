<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\PlayDemoGame;

use App\Application\Service\Demonstration\DemoAccess;
use App\Application\Service\Demonstration\DemoPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Activation\ComponentClosedException;
use App\Domain\Exception\Demonstration\DemoGameNotFoundException;
use App\Domain\Exception\Demonstration\InvalidDemoException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Repository\DemoGameRepositoryInterface;
use App\Domain\ValueObject\Demonstration\DemoMoveKind;

/**
 * Someone who plays takes a decision in the game, or moves its time forward. Nothing leaves the game:
 * no message, task, request nor figure.
 *
 * @implements UseCaseInterface<PlayDemoGameRequest, PlayDemoGameResponse>
 */
final readonly class PlayDemoGameUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private DemoAccess $access,
        private DemoGameRepositoryInterface $games,
        private DemoPresenter $presenter,
    ) {}

    /**
     * @param PlayDemoGameRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ComponentClosedException
     * @throws DemoGameNotFoundException
     * @throws InvalidDemoException
     * @throws AccountNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): PlayDemoGameResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $game = $this->access->played($actor, $request->gameId);
        if (null !== $request->days && null === $request->move) {
            $game->advance($request->days);
        } elseif (null !== $request->move && null === $request->days) {
            $game->play(DemoMoveKind::tryFrom($request->move) ?? throw new InvalidValueException('Unknown decision.'));
        } else {
            throw new InvalidValueException('Either a decision or a number of days is needed, not both.');
        }
        $this->games->save($game);

        return new PlayDemoGameResponse($this->presenter->board($actor, $game));
    }
}
