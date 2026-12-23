<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\GetSource;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class GetSourceRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $sourceId,
    ) {}
}
