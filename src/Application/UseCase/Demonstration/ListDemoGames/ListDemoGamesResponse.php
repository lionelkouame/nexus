<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\ListDemoGames;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Demonstration\DemoGameSummary;

final readonly class ListDemoGamesResponse implements UseCaseResponseInterface
{
    /**
     * @param list<DemoGameSummary> $readModel
     */
    public function __construct(
        public array $readModel,
    ) {}
}
