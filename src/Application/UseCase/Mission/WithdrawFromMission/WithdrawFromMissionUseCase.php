<?php

declare(strict_types=1);

namespace App\Application\UseCase\Mission\WithdrawFromMission;

use App\Application\Service\Mission\MissionAccess;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Notification;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Mission\InvalidAssignmentException;
use App\Domain\Exception\Mission\MissionNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\ReadModel\Mission\ParticipationDetails;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Notification\NotificationId;
use App\Domain\ValueObject\Notification\NotificationType;

/**
 * A member withdraws from a mission, or a coordinator releases them to assign someone else. The
 * other one is told, and the reminders of the mission stop for that member.
 *
 * @implements UseCaseInterface<WithdrawFromMissionRequest, WithdrawFromMissionResponse>
 */
final readonly class WithdrawFromMissionUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private MissionAccess $missionAccess,
        private AccountRepositoryInterface $accounts,
        private MissionRepositoryInterface $missions,
        private NotificationRepositoryInterface $notifications,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param WithdrawFromMissionRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws MissionNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidAssignmentException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): WithdrawFromMissionResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $released = null !== $request->accountId && '' !== $request->accountId && $request->accountId !== $actor->id()->value();
        $mission = $released
            ? $this->missionAccess->load($actor, $request->missionId, HabilitationRole::Coordinator)
            : $this->missionAccess->load($actor, $request->missionId);
        $accountId = $released ? AccountId::make((string) $request->accountId) : $actor->id();
        $participation = $this->missions->findParticipation($mission->id(), $accountId);
        if (null === $participation || $participation->isWithdrawn()) {
            throw InvalidAssignmentException::notParticipating();
        }
        $participation->withdraw();
        $told = $this->accounts->get($released ? $accountId : $mission->publishedBy());
        $notification = new Notification(NotificationId::make($this->idGenerator->generate()), $told->id(), $released ? NotificationType::MissionReleased : NotificationType::MissionWithdrawal, $mission->title()->value(), $this->clock->now());
        $this->transaction->run(function () use ($participation, $told, $actor, $notification): void {
            $this->missions->saveParticipation($participation);
            if ($told->isActive() && !$told->id()->equals($actor->id())) {
                $this->notifications->save($notification);
            }
        });

        return new WithdrawFromMissionResponse(ParticipationDetails::of($participation));
    }
}
