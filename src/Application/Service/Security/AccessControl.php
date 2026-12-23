<?php

declare(strict_types=1);

namespace App\Application\Service\Security;

use App\Domain\Entity\Account;
use App\Domain\Entity\ExceptionalAccessUse;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\MembershipRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessUseId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * Who is acting, and may they? Shared by the use cases (ADR 0012): the
 * presentation adapters pass the signed-in account id as "actorId".
 *
 * Partitioning: inside a structure, business rights (reading and working on the structure's
 * content) come only from the actor's habilitation (member < coordinator < admin). Administering
 * the platform grants no automatic right on that content: a platform administrator keeps only the
 * administrative rights (habilitations, decision history, AI usage) through the
 * "administrative" methods below. Reaching the content without a habilitation takes an
 * exceptional access (issue #100).
 *
 * Two-factor authentication (complement of 14 December 2026, Q4): administering the platform or a
 * structure, and using an exceptional access, are exercised only by an account with an active
 * second factor. Without it the administrative account keeps its ordinary uses, and its
 * privileges wait for the enrolment. An ordinary account has no such obligation.
 */
final readonly class AccessControl
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private HabilitationRepositoryInterface $habilitations,
        private MembershipRepositoryInterface $memberships,
        private ExceptionalAccessRepositoryInterface $exceptionalAccesses,
        private ClockInterface $clock,
        private IdGeneratorInterface $idGenerator,
    ) {}

    /**
     * @throws ActionNotAllowedException when the actor is unknown or inactive
     */
    public function actor(string $actorId): Account
    {
        try {
            $actor = $this->accounts->get(AccountId::make($actorId));
        } catch (AccountNotFoundException|InvalidValueException) {
            throw ActionNotAllowedException::inactiveAccount();
        }
        if (!$actor->isActive()) {
            throw ActionNotAllowedException::inactiveAccount();
        }

        return $actor;
    }

    /**
     * The reader of a public resource: an active account, or null for an anonymous visitor.
     *
     * @throws ActionNotAllowedException
     */
    public function visitor(?string $actorId): ?Account
    {
        return null === $actorId ? null : $this->actor($actorId);
    }

    /**
     * @throws ActionNotAllowedException
     */
    public function platformAdmin(string $actorId): Account
    {
        $actor = $this->actor($actorId);
        if (!$actor->isPlatformAdmin()) {
            throw ActionNotAllowedException::platformAdministratorsOnly();
        }
        if (!$actor->hasSecondFactor()) {
            throw ActionNotAllowedException::secondFactorRequired();
        }

        return $actor;
    }

    /**
     * Whether the actor administers the platform and may act as such: the role is exercised only
     * with an active second factor.
     */
    public function actsAsPlatformAdmin(Account $actor): bool
    {
        return $actor->isPlatformAdmin() && $actor->hasSecondFactor();
    }

    /**
     * The actor's role in the structure: from their habilitation (unless their membership there is
     * suspended or ended, which withdraws it without erasing it), otherwise from an exceptional
     * access in force (approved by another administrator, limited in time), whose use is traced.
     * Null when they have neither.
     */
    public function roleIn(Account $actor, StructureId $structureId): ?HabilitationRole
    {
        $role = $this->habilitations->find($actor->id(), $structureId)?->role();
        if (null !== $role && !$this->membershipWithdrawn($actor, $structureId)) {
            return $role;
        }
        if (!$actor->hasSecondFactor()) {
            // An exceptional access is a privileged access: it stops with the second factor.
            return null;
        }
        $now = $this->clock->now();
        $access = $this->exceptionalAccesses->activeFor($actor->id(), $structureId, $now);
        if (null === $access) {
            return null;
        }
        if ($access->recordUse($now)) {
            $this->exceptionalAccesses->save($access);
            try {
                $this->exceptionalAccesses->addUse(new ExceptionalAccessUse(ExceptionalAccessUseId::make($this->idGenerator->generate()), $access->id(), $now));
            } catch (InvalidValueException $exception) {
                throw new \LogicException('A generated identifier is valid.', 0, $exception);
            }
        }

        return $access->role();
    }

    /**
     * Administering a structure takes an active second factor: without it, the administrator
     * keeps what a coordinator may do.
     */
    public function has(Account $actor, StructureId $structureId, HabilitationRole $role): bool
    {
        if (HabilitationRole::Admin === $role && !$actor->hasSecondFactor()) {
            return false;
        }

        return true === $this->roleIn($actor, $structureId)?->includes($role);
    }

    /**
     * @throws ActionNotAllowedException
     */
    public function require(Account $actor, StructureId $structureId, HabilitationRole $role): void
    {
        if ($this->has($actor, $structureId, $role)) {
            return;
        }
        if (!$actor->hasSecondFactor() && true === $this->roleIn($actor, $structureId)?->includes($role)) {
            throw ActionNotAllowedException::secondFactorRequired();
        }
        throw ActionNotAllowedException::missingRole($role->value);
    }

    /**
     * An administrative right on the structure (managing its habilitations, reading its decision
     * history or its AI usage): the role in the structure, or administering the platform. It never
     * opens the structure's content.
     */
    public function hasAdministrativeRight(Account $actor, StructureId $structureId, HabilitationRole $role): bool
    {
        return $this->actsAsPlatformAdmin($actor) || $this->has($actor, $structureId, $role);
    }

    /**
     * @throws ActionNotAllowedException
     */
    public function requireAdministrativeRight(Account $actor, StructureId $structureId, HabilitationRole $role): void
    {
        if ($this->hasAdministrativeRight($actor, $structureId, $role)) {
            return;
        }
        if ($actor->isPlatformAdmin()) {
            throw ActionNotAllowedException::secondFactorRequired();
        }
        $this->require($actor, $structureId, $role);
    }

    /**
     * Whether the account is an administrative one: it administers the platform or a structure.
     * Such an account is bound to two-factor authentication.
     */
    public function isAdministrative(Account $account): bool
    {
        if ($account->isPlatformAdmin()) {
            return true;
        }
        foreach ($this->habilitations->ofAccount($account->id()) as $habilitation) {
            if (HabilitationRole::Admin === $habilitation->role()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the actor holds an active membership in at least one structure (LOT 01, step 3): an
     * active account alone is not a member of the network, and neither is a habilitation.
     */
    public function isNetworkMember(Account $actor): bool
    {
        foreach ($this->memberships->ofAccount($actor->id()) as $membership) {
            if ($membership->isActive()) {
                return true;
            }
        }

        return false;
    }

    /**
     * A suspended or ended membership in the structure withdraws the habilitation held there.
     * Without any membership (a role given directly by an administrator), the habilitation applies.
     */
    private function membershipWithdrawn(Account $actor, StructureId $structureId): bool
    {
        $membership = $this->memberships->find($actor->id(), $structureId);

        return null !== $membership && !$membership->isActive();
    }

    /**
     * Whether the actor coordinates a structure the member belongs to.
     */
    public function supervises(Account $actor, AccountId $member): bool
    {
        foreach ($this->habilitations->ofAccount($member) as $habilitation) {
            if ($this->has($actor, $habilitation->structureId(), HabilitationRole::Coordinator)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Structures whose internal data the actor may read: those where they hold a habilitation.
     *
     * @return list<StructureId>
     */
    public function readableStructures(Account $actor): array
    {
        $structures = [];
        foreach ($this->habilitations->ofAccount($actor->id()) as $habilitation) {
            if (!$this->membershipWithdrawn($actor, $habilitation->structureId())) {
                $structures[] = $habilitation->structureId();
            }
        }

        return $structures;
    }
}
