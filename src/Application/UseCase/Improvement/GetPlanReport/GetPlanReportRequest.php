<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\GetPlanReport;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class GetPlanReportRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
        public ?string $from = null,
        public ?string $to = null,
    ) {}
}
