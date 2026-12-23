<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\PlanReminder;
use App\Domain\ValueObject\Notification\NotificationId;
use App\Domain\ValueObject\Organisation\OrganisationId;

/**
 * The reminders sent about the improvement plans (LOT 04, § 2).
 */
interface PlanReminderRepositoryInterface
{
    public function save(PlanReminder $reminder): void;

    /**
     * @return list<PlanReminder> from the oldest
     */
    public function ofOrganisation(OrganisationId $organisationId): array;

    /**
     * @return list<PlanReminder> from the oldest
     */
    public function ofSubject(string $subjectId): array;

    /**
     * @return list<PlanReminder>
     */
    public function ofNotification(NotificationId $notificationId): array;
}
