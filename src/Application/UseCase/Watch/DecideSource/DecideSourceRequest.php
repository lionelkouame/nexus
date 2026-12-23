<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\DecideSource;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class DecideSourceRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $sourceId,
        public string $decision,
        public ?string $reason = null,
    ) {}
}
