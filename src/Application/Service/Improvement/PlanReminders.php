<?php

declare(strict_types=1);

namespace App\Application\Service\Improvement;

use App\Domain\Entity\PlanReminder;
use App\Domain\Exception\Notification\NotificationNotFoundException;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\Port\Repository\PlanReminderRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;

/**
 * Stops the reminders that have no object any more: once all those a grouped notification carried are
 * settled, the notification is closed, neither counted nor emailed again.
 */
final readonly class PlanReminders
{
    public function __construct(
        private PlanReminderRepositoryInterface $reminders,
        private NotificationRepositoryInterface $notifications,
    ) {}

    /**
     * @param AccountId|null $recipientId only the reminders of this person
     */
    public function settleSubject(string $subjectId, \DateTimeImmutable $now, ?AccountId $recipientId = null): void
    {
        foreach ($this->reminders->ofSubject($subjectId) as $reminder) {
            if (null === $recipientId || $reminder->recipientId()->equals($recipientId)) {
                $this->settle($reminder, $now);
            }
        }
    }

    public function settle(PlanReminder $reminder, \DateTimeImmutable $now): void
    {
        if (null !== $reminder->settledAt()) {
            return;
        }
        $reminder->settle($now);
        $this->reminders->save($reminder);
        if (array_any($this->reminders->ofNotification($reminder->notificationId()), static fn (PlanReminder $other): bool => null === $other->settledAt())) {
            return;
        }
        try {
            $notification = $this->notifications->get($reminder->notificationId());
        } catch (NotificationNotFoundException) {
            return;
        }
        $notification->close($now);
        $this->notifications->save($notification);
    }
}
