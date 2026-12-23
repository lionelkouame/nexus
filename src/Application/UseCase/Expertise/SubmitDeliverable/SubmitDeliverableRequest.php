<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\SubmitDeliverable;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class SubmitDeliverableRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $requestId,
        public string $content,
        public string $sources,
        public string $limits,
    ) {}
}
