<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\RevokeDemoGuest;

use App\Application\Service\Demonstration\DemoAccess;
use App\Application\Service\Demonstration\DemoPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Activation\ComponentClosedException;
use App\Domain\Exception\Demonstration\DemoGameNotFoundException;
use App\Domain\Exception\Demonstration\DemoGuestNotFoundException;
use App\Domain\Exception\Demonstration\InvalidDemoException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\DemoGameRepositoryInterface;
use App\Domain\ValueObject\Demonstration\DemoGuestId;

/**
 * Those who manage a demonstration revoke the access of a guest, at once.
 *
 * @implements UseCaseInterface<RevokeDemoGuestRequest, RevokeDemoGuestResponse>
 */
final readonly class RevokeDemoGuestUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private DemoAccess $access,
        private DemoGameRepositoryInterface $games,
        private DemoPresenter $presenter,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RevokeDemoGuestRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ComponentClosedException
     * @throws DemoGuestNotFoundException
     * @throws InvalidDemoException
     * @throws AccountNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): RevokeDemoGuestResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $this->access->requireOpen();
        try {
            $guest = $this->games->getGuest(DemoGuestId::make($request->guestId, $this->idValidator));
            $game = $this->access->managed($actor, $guest->gameId()->value());
        } catch (InvalidValueException|DemoGameNotFoundException) {
            throw DemoGuestNotFoundException::withId($request->guestId);
        }
        $guest->revoke($this->clock->now());
        $this->games->saveGuest($guest);

        return new RevokeDemoGuestResponse($this->presenter->board($actor, $game));
    }
}
