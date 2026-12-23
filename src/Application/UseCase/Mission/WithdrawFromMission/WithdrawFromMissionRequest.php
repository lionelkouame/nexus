<?php

declare(strict_types=1);

namespace App\Application\UseCase\Mission\WithdrawFromMission;

use App\Application\UseCase\UseCaseRequestInterface;

/**
 * Without an account, the actor withdraws; with one, a coordinator releases that member.
 */
final readonly class WithdrawFromMissionRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $missionId,
        public ?string $accountId = null,
    ) {}
}
