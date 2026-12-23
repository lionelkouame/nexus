<?php

declare(strict_types=1);

namespace App\Application\Service\Demonstration;

use App\Application\Service\Security\AccessControl;
use App\Domain\Entity\Account;
use App\Domain\Entity\DemoGame;
use App\Domain\Entity\DemoGuest;
use App\Domain\Exception\Activation\ComponentClosedException;
use App\Domain\Exception\Demonstration\DemoGameNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Activation\ComponentAccessInterface;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\DemoGameRepositoryInterface;
use App\Domain\ValueObject\Activation\Component;
use App\Domain\ValueObject\Demonstration\DemoGameId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;

/**
 * Who reaches a demonstration: the coordinators of its structure, who manage it, and its guests
 * while their access is in force, who play. For anyone else it does not exist (404). Everything
 * stays closed outside an isolated demonstration, like ADESS Global Crisis.
 */
final readonly class DemoAccess
{
    public function __construct(
        private AccessControl $accessControl,
        private ComponentAccessInterface $components,
        private DemoGameRepositoryInterface $games,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @throws ComponentClosedException
     */
    public function requireOpen(): void
    {
        if (!$this->components->isOpen(Component::GlobalCrisis)) {
            throw ComponentClosedException::globalCrisis();
        }
    }

    /**
     * @throws ComponentClosedException
     * @throws DemoGameNotFoundException
     */
    public function played(Account $actor, string $id): DemoGame
    {
        $this->requireOpen();
        try {
            $game = $this->games->get(DemoGameId::make($id, $this->idValidator));
        } catch (InvalidValueException) {
            throw DemoGameNotFoundException::withId($id);
        }
        if (!$this->manages($actor, $game) && !$this->isGuest($actor, $game)) {
            throw DemoGameNotFoundException::withId($id);
        }

        return $game;
    }

    /**
     * @throws ComponentClosedException
     * @throws DemoGameNotFoundException
     * @throws ActionNotAllowedException for a guest
     */
    public function managed(Account $actor, string $id): DemoGame
    {
        $game = $this->played($actor, $id);
        $this->accessControl->require($actor, $game->structureId(), HabilitationRole::Coordinator);

        return $game;
    }

    public function manages(Account $actor, DemoGame $game): bool
    {
        return $this->accessControl->has($actor, $game->structureId(), HabilitationRole::Coordinator);
    }

    private function isGuest(Account $actor, DemoGame $game): bool
    {
        $now = $this->clock->now();

        return array_any($this->games->guestsOfAccount($actor->id()), static fn (DemoGuest $guest): bool => $guest->gameId()->equals($game->id()) && $guest->isInForceAt($now));
    }
}
