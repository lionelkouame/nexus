<?php

declare(strict_types=1);

namespace App\Application\UseCase\Membership\ListMyMemberships;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ListMyMembershipsRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
    ) {}
}
