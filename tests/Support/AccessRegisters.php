<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Entity\ExceptionalAccessUse;
use App\Domain\Entity\Membership;
use App\Domain\Exception\ExceptionalAccess\ExceptionalAccessNotFoundException;
use App\Domain\Exception\Membership\MembershipNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\Port\Repository\MembershipRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;
use App\Domain\ValueObject\Membership\MembershipId;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The registers AccessControl reads besides habilitations, for unit tests: the given memberships
 * (none by default) and no exceptional access.
 */
final class AccessRegisters implements MembershipRepositoryInterface, ExceptionalAccessRepositoryInterface, ClockInterface, IdGeneratorInterface
{
    /**
     * @param list<Membership> $memberships
     */
    public function __construct(
        private array $memberships = [],
    ) {}

    /**
     * The last constructor arguments of AccessControl.
     *
     * @return array{self, self, self, self}
     */
    public static function dependencies(Membership ...$memberships): array
    {
        $registers = new self(array_values($memberships));

        return [$registers, $registers, $registers, $registers];
    }

    public function save(Membership|ExceptionalAccess $entity): void {}

    public function get(MembershipId|ExceptionalAccessId $id): never
    {
        throw $id instanceof MembershipId ? MembershipNotFoundException::withId($id->value()) : ExceptionalAccessNotFoundException::withId($id->value());
    }

    public function find(AccountId $accountId, StructureId $structureId): ?Membership
    {
        foreach ($this->memberships as $membership) {
            if ($membership->accountId()->equals($accountId) && $membership->structureId()->equals($structureId)) {
                return $membership;
            }
        }

        return null;
    }

    public function ofAccount(AccountId $accountId): array
    {
        return array_values(array_filter($this->memberships, static fn (Membership $membership): bool => $membership->accountId()->equals($accountId)));
    }

    public function ofStructure(StructureId $structureId): array
    {
        return array_values(array_filter($this->memberships, static fn (Membership $membership): bool => $membership->structureId()->equals($structureId)));
    }

    public function activeFor(AccountId $accountId, StructureId $structureId, \DateTimeImmutable $now): ?ExceptionalAccess
    {
        return null;
    }

    public function all(): array
    {
        return [];
    }

    public function addUse(ExceptionalAccessUse $use): void {}

    public function usesOf(ExceptionalAccessId $id): array
    {
        return [];
    }

    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }

    public function generate(): string
    {
        return 'id';
    }
}
