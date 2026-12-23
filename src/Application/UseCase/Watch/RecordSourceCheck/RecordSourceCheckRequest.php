<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\RecordSourceCheck;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class RecordSourceCheckRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $sourceId,
        public bool $reachable,
        public ?string $note = null,
    ) {}
}
