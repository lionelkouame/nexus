<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanPerson;

final readonly class PlanPersonOutput
{
    public function __construct(
        public string $accessId,
        public string $name,
    ) {}

    public static function fromReadModel(PlanPerson $person): self
    {
        return new self(
            $person->accessId,
            $person->name,
        );
    }
}
