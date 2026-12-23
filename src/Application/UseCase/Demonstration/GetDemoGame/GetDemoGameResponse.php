<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\GetDemoGame;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Demonstration\DemoBoard;

final readonly class GetDemoGameResponse implements UseCaseResponseInterface
{
    public function __construct(
        public DemoBoard $readModel,
    ) {}
}
