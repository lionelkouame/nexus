<?php

declare(strict_types=1);

namespace App\Application\UseCase\Membership\ListStructureMemberships;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Membership\MembershipDetails;

final readonly class ListStructureMembershipsResponse implements UseCaseResponseInterface
{
    /**
     * @param list<MembershipDetails> $readModel
     */
    public function __construct(
        public array $readModel,
    ) {}
}
