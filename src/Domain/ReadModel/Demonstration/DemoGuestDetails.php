<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Demonstration;

final readonly class DemoGuestDetails
{
    public function __construct(
        public string $id,
        public string $name,
        public string $startsOn,
        public string $endsOn,
        public string $status,
    ) {}
}
