<?php

declare(strict_types=1);

namespace App\Infrastructure\Scheduler\Symfony;

use Symfony\Component\Console\Messenger\RunCommandMessage;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * The recurring jobs of the platform, run by `bin/console messenger:consume scheduler_default`.
 */
#[AsSchedule]
final readonly class MainSchedule implements ScheduleProviderInterface
{
    public function __construct(
        private CacheInterface $cache,
    ) {}

    public function getSchedule(): Schedule
    {
        return new Schedule()
            ->stateful($this->cache)
            ->processOnlyLastMissedRun(true)
            ->add(
                RecurringMessage::cron('0 * * * *', new RunCommandMessage('app:notifications:send-digests')),
                RecurringMessage::cron('0 7 * * *', new RunCommandMessage('app:missions:remind-due')),
                RecurringMessage::cron('0 7 * * *', new RunCommandMessage('app:plans:remind')),
                RecurringMessage::cron('*/15 * * * *', new RunCommandMessage('app:publications:publish-due')),
            );
    }
}
