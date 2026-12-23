<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\CreateDemoGame;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class CreateDemoGameRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $structureId,
        public string $name,
        public string $referenceOn,
    ) {}
}
