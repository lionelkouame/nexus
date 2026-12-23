<?php

declare(strict_types=1);

namespace App\Application\UseCase\Mission\WithdrawFromMission;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Mission\ParticipationDetails;

final readonly class WithdrawFromMissionResponse implements UseCaseResponseInterface
{
    public function __construct(
        public ParticipationDetails $readModel,
    ) {}
}
