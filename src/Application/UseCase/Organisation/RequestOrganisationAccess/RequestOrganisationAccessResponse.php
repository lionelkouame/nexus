<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RequestOrganisationAccess;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Organisation\OrganisationAccessDetails;

final readonly class RequestOrganisationAccessResponse implements UseCaseResponseInterface
{
    public function __construct(
        public OrganisationAccessDetails $readModel,
    ) {}
}
