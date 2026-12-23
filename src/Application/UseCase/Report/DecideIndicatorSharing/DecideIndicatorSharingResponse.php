<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\DecideIndicatorSharing;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Report\IndicatorSharing;

final readonly class DecideIndicatorSharingResponse implements UseCaseResponseInterface
{
    public function __construct(
        public IndicatorSharing $readModel,
    ) {}
}
