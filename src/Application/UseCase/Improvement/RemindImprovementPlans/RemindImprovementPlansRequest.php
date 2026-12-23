<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\RemindImprovementPlans;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class RemindImprovementPlansRequest implements UseCaseRequestInterface
{
    public function __construct(
        public int $waitingFirst = 7,
        public int $waitingSecond = 15,
        public int $dueEarly = 30,
        public int $dueNear = 7,
    ) {}
}
