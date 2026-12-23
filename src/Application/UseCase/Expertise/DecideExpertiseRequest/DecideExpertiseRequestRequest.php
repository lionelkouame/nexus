<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\DecideExpertiseRequest;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class DecideExpertiseRequestRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $requestId,
        public string $decision,
        public ?string $answer = null,
        public ?string $projectId = null,
        public ?string $dueOn = null,
        public ?string $existingWork = null,
    ) {}
}
