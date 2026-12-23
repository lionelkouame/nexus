<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\GetInternationalReport;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class GetInternationalReportRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public ?string $quarter = null,
    ) {}
}
