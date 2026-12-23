<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Notification;

use App\Domain\Entity\Notification;

final readonly class NotificationDetails
{
    public function __construct(
        public string $id,
        public string $type,
        public string $subject,
        public bool $read,
        public \DateTimeImmutable $createdAt,
        public bool $closed = false,
    ) {}

    public static function of(Notification $notification): self
    {
        return new self($notification->id()->value(), $notification->type()->value, $notification->subject(), $notification->isRead(), $notification->createdAt(), $notification->isClosed());
    }
}
