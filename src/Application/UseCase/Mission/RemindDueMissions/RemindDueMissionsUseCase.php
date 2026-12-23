<?php

declare(strict_types=1);

namespace App\Application\UseCase\Mission\RemindDueMissions;

use App\Application\Service\Expertise\ExpertiseMissions;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Notification;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Mission\AlreadyParticipatingException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\ReadModel\Preference\RunReport;
use App\Domain\ValueObject\Notification\NotificationId;
use App\Domain\ValueObject\Notification\NotificationType;
use App\Domain\ValueObject\Shared\Day;

/**
 * Scheduled: notifies, once, every volunteer assigned to a mission due within the next days.
 *
 * @implements UseCaseInterface<RemindDueMissionsRequest, RemindDueMissionsResponse>
 */
final readonly class RemindDueMissionsUseCase implements UseCaseInterface
{
    public function __construct(
        private MissionRepositoryInterface $missions,
        private ExpertiseMissions $expertise,
        private NotificationRepositoryInterface $notifications,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RemindDueMissionsRequest $request
     *
     * @throws InvalidValueException
     * @throws AlreadyParticipatingException
     */
    public function execute(UseCaseRequestInterface $request): RemindDueMissionsResponse
    {
        if ($request->withinDays < 0 || $request->withinDays > 30) {
            throw new InvalidValueException('Reminders look between 0 and 30 days ahead.');
        }
        $now = $this->clock->now();
        $reminded = 0;
        foreach ($this->missions->dueBetween(Day::of($now), Day::of($now->modify(\sprintf('+%d days', $request->withinDays)))) as $mission) {
            if ($this->expertise->isOver($mission)) {
                continue;
            }
            foreach ($this->missions->participationsOf($mission->id()) as $participation) {
                if (!$participation->remind($now)) {
                    continue;
                }
                $this->notifications->save(new Notification(NotificationId::make($this->idGenerator->generate()), $participation->accountId(), NotificationType::MissionDueSoon, $mission->title()->value(), $now));
                $this->missions->saveParticipation($participation);
                ++$reminded;
            }
        }

        return new RemindDueMissionsResponse(new RunReport($reminded));
    }
}
