<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\Membership;
use App\Domain\Exception\Membership\MembershipNotFoundException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Membership\MembershipId;
use App\Domain\ValueObject\Structure\StructureId;

interface MembershipRepositoryInterface
{
    public function save(Membership $membership): void;

    /**
     * @throws MembershipNotFoundException
     */
    public function get(MembershipId $id): Membership;

    public function find(AccountId $accountId, StructureId $structureId): ?Membership;

    /**
     * @return list<Membership>
     */
    public function ofAccount(AccountId $accountId): array;

    /**
     * @return list<Membership>
     */
    public function ofStructure(StructureId $structureId): array;
}
