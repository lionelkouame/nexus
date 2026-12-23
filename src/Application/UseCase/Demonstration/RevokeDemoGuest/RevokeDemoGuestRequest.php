<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\RevokeDemoGuest;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class RevokeDemoGuestRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $guestId,
    ) {}
}
