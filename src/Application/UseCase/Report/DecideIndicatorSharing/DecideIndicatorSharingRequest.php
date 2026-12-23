<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\DecideIndicatorSharing;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class DecideIndicatorSharingRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
        public string $indicator,
        public string $level,
    ) {}
}
