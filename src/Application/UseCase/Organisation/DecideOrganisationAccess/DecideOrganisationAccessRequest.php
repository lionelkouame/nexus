<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\DecideOrganisationAccess;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class DecideOrganisationAccessRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $accessId,
        public string $decision,
        public ?string $reason = null,
    ) {}
}
