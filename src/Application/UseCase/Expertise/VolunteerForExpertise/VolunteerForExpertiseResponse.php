<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\VolunteerForExpertise;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Mission\ParticipationDetails;

final readonly class VolunteerForExpertiseResponse implements UseCaseResponseInterface
{
    public function __construct(
        public ParticipationDetails $readModel,
    ) {}
}
