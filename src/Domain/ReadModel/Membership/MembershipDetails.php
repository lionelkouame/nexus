<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Membership;

use App\Domain\Entity\Account;
use App\Domain\Entity\Membership;
use App\Domain\Entity\Structure;

final readonly class MembershipDetails
{
    public function __construct(
        public string $id,
        public string $accountId,
        public string $accountName,
        public string $structureId,
        public string $structureCode,
        public string $structureName,
        public string $category,
        public string $status,
        public \DateTimeImmutable $effectiveFrom,
    ) {}

    public static function of(Membership $membership, Account $account, Structure $structure): self
    {
        return new self(
            $membership->id()->value(),
            $account->id()->value(),
            $account->displayName()->value(),
            $structure->id()->value(),
            $structure->code()->value(),
            $structure->name()->value(),
            $membership->category()->value,
            $membership->status()->value,
            $membership->effectiveFrom(),
        );
    }
}
