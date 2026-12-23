<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use App\Domain\ReadModel\Expertise\ExpertiseVolunteer;

final readonly class ExpertiseVolunteerOutput
{
    public function __construct(
        public string $accountId,
        public string $name,
        public ?string $conflict,
        public bool $assigned,
        public ?bool $skillVerified,
    ) {}

    public static function fromReadModel(ExpertiseVolunteer $volunteer): self
    {
        return new self(
            $volunteer->accountId,
            $volunteer->name,
            $volunteer->conflict,
            $volunteer->assigned,
            $volunteer->skillVerified,
        );
    }
}
