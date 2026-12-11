<?php

declare(strict_types=1);

namespace App\Application\UseCase\ExceptionalAccess\RequestExceptionalAccess;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\ExceptionalAccess\ExceptionalAccessDetails;

final readonly class RequestExceptionalAccessResponse implements UseCaseResponseInterface
{
    public function __construct(
        public ExceptionalAccessDetails $readModel,
    ) {}
}
