<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\ProposeSource;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Watch\WatchedSourceDetails;

final readonly class ProposeSourceResponse implements UseCaseResponseInterface
{
    public function __construct(
        public WatchedSourceDetails $readModel,
    ) {}
}
