<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\SubmitExpertiseRequest;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Expertise\ExpertiseDetails;

final readonly class SubmitExpertiseRequestResponse implements UseCaseResponseInterface
{
    public function __construct(
        public ExpertiseDetails $readModel,
    ) {}
}
