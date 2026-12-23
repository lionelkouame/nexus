<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration;

use App\Domain\ReadModel\Demonstration\DemoGuestDetails;

final readonly class DemoGuestOutput
{
    public function __construct(
        public string $id,
        public string $name,
        public string $startsOn,
        public string $endsOn,
        public string $status,
    ) {}

    public static function fromReadModel(DemoGuestDetails $guest): self
    {
        return new self(
            $guest->id,
            $guest->name,
            $guest->startsOn,
            $guest->endsOn,
            $guest->status,
        );
    }
}
