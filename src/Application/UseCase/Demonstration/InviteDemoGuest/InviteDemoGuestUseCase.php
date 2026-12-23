<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\InviteDemoGuest;

use App\Application\Service\Demonstration\DemoAccess;
use App\Application\Service\Demonstration\DemoPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\DemoGuest;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Activation\ComponentClosedException;
use App\Domain\Exception\Demonstration\DemoGameNotFoundException;
use App\Domain\Exception\Demonstration\InvalidDemoException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DemoGameRepositoryInterface;
use App\Domain\ValueObject\Demonstration\DemoGuestId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\EmailAddress;

/**
 * Those who manage a demonstration open it to a named person, between two days.
 *
 * @implements UseCaseInterface<InviteDemoGuestRequest, InviteDemoGuestResponse>
 */
final readonly class InviteDemoGuestUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private DemoAccess $access,
        private DemoGameRepositoryInterface $games,
        private AccountRepositoryInterface $accounts,
        private DemoPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param InviteDemoGuestRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ComponentClosedException
     * @throws DemoGameNotFoundException
     * @throws InvalidDemoException
     * @throws AccountNotFoundException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): InviteDemoGuestResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $game = $this->access->managed($actor, $request->gameId);
        $account = $this->accounts->findByEmail(new EmailAddress($request->email));
        if (null === $account || !$account->isActive()) {
            throw InvalidDemoException::unusableAccount();
        }
        $now = $this->clock->now();
        if (array_any($this->games->guestsOf($game->id()), static fn (DemoGuest $guest): bool => $guest->accountId()->equals($account->id()) && $guest->isOpenAt($now))) {
            throw InvalidDemoException::alreadyInvited();
        }
        $this->games->saveGuest(new DemoGuest(DemoGuestId::make($this->idGenerator->generate()), $game->id(), $account->id(), new Day($request->startsOn), new Day($request->endsOn), $actor->id(), $now));

        return new InviteDemoGuestResponse($this->presenter->board($actor, $game));
    }
}
