<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Notification\NotificationId;
use App\Domain\ValueObject\Notification\NotificationType;

/**
 * An in-app message to a member about an event that concerns them.
 */
final class Notification
{
    private ?\DateTimeImmutable $readAt = null;
    private ?\DateTimeImmutable $closedAt = null;

    public function __construct(
        private NotificationId $id,
        private AccountId $accountId,
        private NotificationType $type,
        private string $subject,
        private \DateTimeImmutable $createdAt,
    ) {
        $this->subject = mb_substr(trim($subject), 0, 200);
    }

    public function markRead(\DateTimeImmutable $now): void
    {
        $this->readAt ??= $now;
    }

    public function isRead(): bool
    {
        return null !== $this->readAt;
    }

    /**
     * It has no object any more: it is not counted nor emailed again. That is not reading it.
     */
    public function close(\DateTimeImmutable $now): void
    {
        $this->closedAt ??= $now;
    }

    public function isClosed(): bool
    {
        return null !== $this->closedAt;
    }

    public function belongsTo(AccountId $accountId): bool
    {
        return $this->accountId->equals($accountId);
    }

    public function id(): NotificationId
    {
        return $this->id;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function type(): NotificationType
    {
        return $this->type;
    }

    public function subject(): string
    {
        return $this->subject;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function readAt(): ?\DateTimeImmutable
    {
        return $this->readAt;
    }
}
