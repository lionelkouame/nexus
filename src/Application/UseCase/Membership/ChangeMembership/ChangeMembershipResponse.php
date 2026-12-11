<?php

declare(strict_types=1);

namespace App\Application\UseCase\Membership\ChangeMembership;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Membership\MembershipDetails;

final readonly class ChangeMembershipResponse implements UseCaseResponseInterface
{

    public function __construct(
        public MembershipDetails $readModel,
    ) {}
}
