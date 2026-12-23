<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\ListDemoGames;

use App\Application\Service\Demonstration\DemoAccess;
use App\Application\Service\Demonstration\DemoPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Activation\ComponentClosedException;
use App\Domain\Exception\Demonstration\DemoGameNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\DemoGameRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;

/**
 * The demonstrations a person manages, and those they are invited to today.
 *
 * @implements UseCaseInterface<ListDemoGamesRequest, ListDemoGamesResponse>
 */
final readonly class ListDemoGamesUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private DemoAccess $access,
        private DemoGameRepositoryInterface $games,
        private HabilitationRepositoryInterface $habilitations,
        private DemoPresenter $presenter,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ListDemoGamesRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ComponentClosedException
     * @throws DemoGameNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ListDemoGamesResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $this->access->requireOpen();
        $games = [];
        foreach ($this->habilitations->ofAccount($actor->id()) as $habilitation) {
            foreach ($this->games->ofStructure($habilitation->structureId()) as $game) {
                if ($this->access->manages($actor, $game)) {
                    $games[$game->id()->value()] = $this->presenter->summary($actor, $game);
                }
            }
        }
        foreach ($this->games->guestsOfAccount($actor->id()) as $guest) {
            if ($guest->isInForceAt($this->clock->now())) {
                $games[$guest->gameId()->value()] ??= $this->presenter->summary($actor, $this->games->get($guest->gameId()));
            }
        }

        return new ListDemoGamesResponse(array_values($games));
    }
}
