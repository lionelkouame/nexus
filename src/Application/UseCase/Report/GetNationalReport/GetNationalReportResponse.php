<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\GetNationalReport;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Report\NationalReport;

final readonly class GetNationalReportResponse implements UseCaseResponseInterface
{
    public function __construct(
        public NationalReport $readModel,
    ) {}
}
