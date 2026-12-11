<?php

declare(strict_types=1);

namespace App\Application\UseCase\ExceptionalAccess\RequestExceptionalAccess;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class RequestExceptionalAccessRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $structureId,
        public string $role,
        public string $justification,
        public int $hours,
    ) {}
}
