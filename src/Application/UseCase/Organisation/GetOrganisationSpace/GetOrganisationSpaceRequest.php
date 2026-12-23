<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\GetOrganisationSpace;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class GetOrganisationSpaceRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
    ) {}
}
