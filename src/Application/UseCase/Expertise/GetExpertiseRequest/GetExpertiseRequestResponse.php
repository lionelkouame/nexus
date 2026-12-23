<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\GetExpertiseRequest;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Expertise\ExpertiseDetails;

final readonly class GetExpertiseRequestResponse implements UseCaseResponseInterface
{
    public function __construct(
        public ExpertiseDetails $readModel,
    ) {}
}
