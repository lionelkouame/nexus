<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\DueReminder;
use App\Domain\ValueObject\Improvement\PlanReminderId;
use App\Domain\ValueObject\Improvement\ReminderStep;
use App\Domain\ValueObject\Notification\NotificationId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;

/**
 * A reminder sent to one person about one subject of a plan, inside a grouped notification. Sending
 * it is neither consulting nor deciding. It is settled when it has no object any more.
 */
final class PlanReminder
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private string $subjectId;
    private ReminderStep $step;
    private Day $referenceOn;
    private int $round;
    private ?\DateTimeImmutable $settledAt = null;

    public function __construct(
        private PlanReminderId $id,
        private OrganisationId $organisationId,
        private AccountId $recipientId,
        DueReminder $due,
        private NotificationId $notificationId,
        private \DateTimeImmutable $sentAt,
    ) {
        $this->subjectId = $due->subjectId;
        $this->step = $due->step;
        $this->referenceOn = $due->referenceOn;
        $this->round = $due->round;
    }

    public function settle(\DateTimeImmutable $now): void
    {
        $this->settledAt ??= $now;
    }

    public function key(): string
    {
        return new DueReminder($this->subjectId, $this->step, $this->referenceOn, $this->round)->keyFor($this->recipientId);
    }

    public function id(): PlanReminderId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function subjectId(): string
    {
        return $this->subjectId;
    }

    public function step(): ReminderStep
    {
        return $this->step;
    }

    public function recipientId(): AccountId
    {
        return $this->recipientId;
    }

    public function notificationId(): NotificationId
    {
        return $this->notificationId;
    }

    public function sentAt(): \DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function settledAt(): ?\DateTimeImmutable
    {
        return $this->settledAt;
    }
}
