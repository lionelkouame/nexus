<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\PlanReminder;
use App\Domain\Port\Repository\PlanReminderRepositoryInterface;
use App\Domain\ValueObject\Notification\NotificationId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrinePlanReminderRepository implements PlanReminderRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(PlanReminder $reminder): void
    {
        $this->entityManager->persist($reminder);
        $this->entityManager->flush();
    }

    public function ofOrganisation(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(PlanReminder::class)->findBy(['organisationId' => $organisationId], ['sentAt' => 'ASC', 'id' => 'ASC']);
    }

    public function ofSubject(string $subjectId): array
    {
        return $this->entityManager->getRepository(PlanReminder::class)->findBy(['subjectId' => $subjectId], ['sentAt' => 'ASC', 'id' => 'ASC']);
    }

    public function ofNotification(NotificationId $notificationId): array
    {
        return $this->entityManager->getRepository(PlanReminder::class)->findBy(['notificationId' => $notificationId]);
    }
}
