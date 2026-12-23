<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\ListDemoGames;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ListDemoGamesRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
    ) {}
}
