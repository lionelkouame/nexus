<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration;

use App\Domain\ReadModel\Demonstration\DemoReminder;

final readonly class DemoReminderOutput
{
    public function __construct(
        public string $code,
        public string $step,
    ) {}

    public static function fromReadModel(DemoReminder $reminder): self
    {
        return new self(
            $reminder->code,
            $reminder->step,
        );
    }
}
