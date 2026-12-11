<?php

declare(strict_types=1);

namespace App\Application\UseCase\ExceptionalAccess\ListExceptionalAccesses;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\ExceptionalAccess\ExceptionalAccessList;

final readonly class ListExceptionalAccessesResponse implements UseCaseResponseInterface
{
    public function __construct(
        public ExceptionalAccessList $readModel,
    ) {}
}
