<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\AdvancePlanAction;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class AdvancePlanActionRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $actionId,
        public string $step,
        public ?string $reason = null,
        public ?string $dueOn = null,
        public ?string $responsible = null,
    ) {}
}
