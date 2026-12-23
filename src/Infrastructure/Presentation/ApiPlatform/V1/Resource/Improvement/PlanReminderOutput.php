<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanReminderDetails;

final readonly class PlanReminderOutput
{
    public function __construct(
        public string $step,
        public string $recipientName,
        public string $sentAt,
        public bool $settled,
    ) {}

    public static function fromReadModel(PlanReminderDetails $reminder): self
    {
        return new self(
            $reminder->step,
            $reminder->recipientName,
            $reminder->sentAt->format(\DATE_ATOM),
            $reminder->settled,
        );
    }
}
