<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\Notification;
use App\Domain\Exception\Notification\NotificationNotFoundException;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Notification\NotificationId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineNotificationRepository implements NotificationRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function save(Notification $notification): void
    {
        $this->entityManager->persist($notification);
        $this->entityManager->flush();
    }

    public function get(NotificationId $id): Notification
    {
        return $this->entityManager->find(Notification::class, $id->value()) ?? throw NotificationNotFoundException::withId($id->value());
    }

    public function ofAccount(AccountId $accountId, int $limit = 50): array
    {
        return $this->entityManager->getRepository(Notification::class)->findBy(['accountId' => $accountId], ['createdAt' => 'DESC'], $limit);
    }

    public function unreadOf(AccountId $accountId): array
    {
        return $this->entityManager->getRepository(Notification::class)->findBy(['accountId' => $accountId, 'readAt' => null, 'closedAt' => null]);
    }

    public function countUnread(AccountId $accountId): int
    {
        return $this->entityManager->getRepository(Notification::class)->count(['accountId' => $accountId, 'readAt' => null, 'closedAt' => null]);
    }
}
