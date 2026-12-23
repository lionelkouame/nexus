<?php

declare(strict_types=1);

namespace App\Application\UseCase\Report\GetIndicatorSharing;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Report\IndicatorSharing;

final readonly class GetIndicatorSharingResponse implements UseCaseResponseInterface
{
    public function __construct(
        public IndicatorSharing $readModel,
    ) {}
}
