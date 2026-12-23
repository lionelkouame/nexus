<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\ReportSourceChange;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Watch\WatchedSourceDetails;

final readonly class ReportSourceChangeResponse implements UseCaseResponseInterface
{
    public function __construct(
        public WatchedSourceDetails $readModel,
    ) {}
}
