<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\DecideSourceChange;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class DecideSourceChangeRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $changeId,
        public string $decision,
        public ?string $reason = null,
    ) {}
}
