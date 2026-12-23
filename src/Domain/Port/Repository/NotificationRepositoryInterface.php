<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\Notification;
use App\Domain\Exception\Notification\NotificationNotFoundException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Notification\NotificationId;

interface NotificationRepositoryInterface
{
    public function save(Notification $notification): void;

    /**
     * @throws NotificationNotFoundException
     */
    public function get(NotificationId $id): Notification;

    /**
     * Most recent first.
     *
     * @return list<Notification>
     */
    public function ofAccount(AccountId $accountId, int $limit = 50): array;

    /**
     * @return list<Notification> not read, and which still have an object
     */
    public function unreadOf(AccountId $accountId): array;

    public function countUnread(AccountId $accountId): int;
}
