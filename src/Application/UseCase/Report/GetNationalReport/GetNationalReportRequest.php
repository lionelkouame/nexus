<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\GetNationalReport;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class GetNationalReportRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $structureId,
        public ?string $from = null,
        public ?string $to = null,
    ) {}
}
