<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Entity\Habilitation;
use App\Domain\Entity\Membership;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\MembershipRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Membership\MembershipId;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Structure\StructureId;
use Symfony\Component\Uid\Uuid;

/**
 * Gives an account a role in a structure, without going through an administrator. Like the
 * members taken over at step 3 of LOT 01, the account is also an active member of the structure.
 * An administrator of a structure is given a second factor, mandatory for their role (issue #121),
 * unless $secondFactor is false.
 */
final readonly class HabilitationFactory
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private HabilitationRepositoryInterface $habilitations,
        private MembershipRepositoryInterface $memberships,
        private AccountFactory $accountFactory,
    ) {}

    public function grant(string $email, string $structureId, string $role, bool $secondFactor = true): string
    {
        if ('admin' === $role && $secondFactor) {
            $this->accountFactory->withSecondFactor($email);
        }
        $account = $this->accounts->findByEmail(new EmailAddress($email)) ?? throw new \LogicException('Unknown account.');
        $id = Uuid::v7()->toRfc4122();
        $this->habilitations->save(new Habilitation(HabilitationId::make($id), $account->id(), StructureId::make($structureId), HabilitationRole::from($role), $account->id(), new \DateTimeImmutable()));
        if (null === $this->memberships->find($account->id(), StructureId::make($structureId))) {
            $this->memberships->save(Membership::start(MembershipId::make(Uuid::v7()->toRfc4122()), $account->id(), StructureId::make($structureId), new \DateTimeImmutable()));
        }

        return $id;
    }
}
