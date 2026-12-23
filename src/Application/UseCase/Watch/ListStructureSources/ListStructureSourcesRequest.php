<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\ListStructureSources;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ListStructureSourcesRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $structureId,
    ) {}
}
