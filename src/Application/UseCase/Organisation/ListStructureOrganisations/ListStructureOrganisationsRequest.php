<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\ListStructureOrganisations;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ListStructureOrganisationsRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $structureId,
    ) {}
}
