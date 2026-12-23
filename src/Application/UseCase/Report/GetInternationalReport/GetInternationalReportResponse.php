<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\GetInternationalReport;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Report\InternationalReport;

final readonly class GetInternationalReportResponse implements UseCaseResponseInterface
{
    public function __construct(
        public InternationalReport $readModel,
    ) {}
}
