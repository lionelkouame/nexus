<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\ChangeOrganisationStatus;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ChangeOrganisationStatusRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
        public string $decision,
        public ?string $reference = null,
        public ?string $reason = null,
    ) {}
}
