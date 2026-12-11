<?php

declare(strict_types=1);

namespace App\Application\UseCase\Membership\ListStructureMemberships;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ListStructureMembershipsRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $structureId,
    ) {}
}
