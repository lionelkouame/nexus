<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RequestOrganisationAccess;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class RequestOrganisationAccessRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
        public string $email,
        public string $endsOn,
    ) {}
}
