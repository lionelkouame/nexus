<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Demonstration;

/**
 * A reminder the game shows. It is sent to nobody.
 */
final readonly class DemoReminder
{
    public function __construct(
        public string $code,
        public string $step,
    ) {}
}
