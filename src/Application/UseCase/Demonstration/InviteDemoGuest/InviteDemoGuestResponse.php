<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\InviteDemoGuest;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Demonstration\DemoBoard;

final readonly class InviteDemoGuestResponse implements UseCaseResponseInterface
{
    public function __construct(
        public DemoBoard $readModel,
    ) {}
}
