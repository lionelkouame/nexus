<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\GetOrganisationSpace;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Organisation\OrganisationSpace;

final readonly class GetOrganisationSpaceResponse implements UseCaseResponseInterface
{
    public function __construct(
        public OrganisationSpace $readModel,
    ) {}
}
