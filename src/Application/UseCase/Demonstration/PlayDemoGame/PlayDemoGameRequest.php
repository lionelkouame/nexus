<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\PlayDemoGame;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class PlayDemoGameRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $gameId,
        public ?string $move = null,
        public ?int $days = null,
    ) {}
}
