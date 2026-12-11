<?php

declare(strict_types=1);

namespace App\Application\UseCase\ExceptionalAccess\ListExceptionalAccesses;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ListExceptionalAccessesRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
    ) {}
}
