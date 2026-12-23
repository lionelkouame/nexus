<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\ListOrganisationExpertise;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ListOrganisationExpertiseRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
    ) {}
}
