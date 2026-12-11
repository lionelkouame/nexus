<?php

declare(strict_types=1);

namespace App\Application\Service\Security;

use App\Domain\Entity\Account;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Entity\ExceptionalAccessUse;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessUseId;
use App\Domain\ValueObject\Account\AccountId;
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
 */
final readonly class AccessControl
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private HabilitationRepositoryInterface $habilitations,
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

        return $actor;
    }

    /**
     * The actor's role in the structure: from their habilitation, otherwise from an exceptional
     * access in force (approved by another administrator, limited in time), whose use is traced.
     * Null when they have neither.
     */
    public function roleIn(Account $actor, StructureId $structureId): ?HabilitationRole
    {
        $role = $this->habilitations->find($actor->id(), $structureId)?->role();
        if (null !== $role) {
            return $role;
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

    public function has(Account $actor, StructureId $structureId, HabilitationRole $role): bool
    {
        return true === $this->roleIn($actor, $structureId)?->includes($role);
    }

    /**
     * @throws ActionNotAllowedException
     */
    public function require(Account $actor, StructureId $structureId, HabilitationRole $role): void
    {
        if (!$this->has($actor, $structureId, $role)) {
            throw ActionNotAllowedException::missingRole($role->value);
        }
    }

    /**
     * An administrative right on the structure (managing its habilitations, reading its decision
     * history or its AI usage): the role in the structure, or administering the platform. It never
     * opens the structure's content.
     */
    public function hasAdministrativeRight(Account $actor, StructureId $structureId, HabilitationRole $role): bool
    {
        return $actor->isPlatformAdmin() || $this->has($actor, $structureId, $role);
    }

    /**
     * @throws ActionNotAllowedException
     */
    public function requireAdministrativeRight(Account $actor, StructureId $structureId, HabilitationRole $role): void
    {
        if (!$this->hasAdministrativeRight($actor, $structureId, $role)) {
            throw ActionNotAllowedException::missingRole($role->value);
        }
    }

    /**
     * Whether the actor holds a habilitation in at least one structure: a valid membership of the
     * network, which an active account alone is not.
     */
    public function isNetworkMember(Account $actor): bool
    {
        return [] !== $this->habilitations->ofAccount($actor->id());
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
        return array_map(static fn ($habilitation): StructureId => $habilitation->structureId(), $this->habilitations->ofAccount($actor->id()));
    }
}
