<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\RevokeDemoGuest;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Demonstration\DemoBoard;

final readonly class RevokeDemoGuestResponse implements UseCaseResponseInterface
{
    public function __construct(
        public DemoBoard $readModel,
    ) {}
}
