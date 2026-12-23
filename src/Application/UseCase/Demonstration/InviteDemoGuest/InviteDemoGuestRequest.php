<?php

declare(strict_types=1);

namespace App\Application\UseCase\Demonstration\InviteDemoGuest;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class InviteDemoGuestRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $gameId,
        public string $email,
        public string $startsOn,
        public string $endsOn,
    ) {}
}
