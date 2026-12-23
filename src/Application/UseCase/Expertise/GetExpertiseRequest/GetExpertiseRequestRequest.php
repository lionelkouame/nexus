<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\GetExpertiseRequest;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class GetExpertiseRequestRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $requestId,
    ) {}
}
