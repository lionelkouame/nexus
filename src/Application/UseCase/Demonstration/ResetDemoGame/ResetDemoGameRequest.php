<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\ResetDemoGame;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ResetDemoGameRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $gameId,
    ) {}
}
