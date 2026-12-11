<?php

declare(strict_types=1);

namespace App\Application\UseCase\Membership\ChangeMembership;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ChangeMembershipRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $membershipId,
        public ?string $category,
        public ?string $status,
    ) {}
}
