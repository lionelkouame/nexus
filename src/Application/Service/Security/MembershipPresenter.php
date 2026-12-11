<?php

declare(strict_types=1);

namespace App\Application\Service\Security;

use App\Domain\Entity\Membership;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ReadModel\Membership\MembershipDetails;

/**
 * Builds the read model of a membership with the names of its account and structure.
 */
final readonly class MembershipPresenter
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private StructureRepositoryInterface $structures,
    ) {}

    /**
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     */
    public function present(Membership $membership): MembershipDetails
    {
        return MembershipDetails::of($membership, $this->accounts->get($membership->accountId()), $this->structures->get($membership->structureId()));
    }

    /**
     * @param list<Membership> $memberships
     *
     * @return list<MembershipDetails>
     *
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     */
    public function presentAll(array $memberships): array
    {
        return array_map($this->present(...), $memberships);
    }
}
