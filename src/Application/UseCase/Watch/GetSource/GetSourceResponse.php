<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\GetSource;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Watch\WatchedSourceDetails;

final readonly class GetSourceResponse implements UseCaseResponseInterface
{
    public function __construct(
        public WatchedSourceDetails $readModel,
    ) {}
}
