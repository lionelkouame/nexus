<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RegisterOrganisation;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class RegisterOrganisationRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $structureId,
        public string $name,
        public string $legalIdentifier,
        public bool $fictitious = false,
    ) {}
}
