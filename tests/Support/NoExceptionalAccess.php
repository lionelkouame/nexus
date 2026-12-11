<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Entity\ExceptionalAccessUse;
use App\Domain\Exception\ExceptionalAccess\ExceptionalAccessNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The last dependencies of AccessControl in unit tests that do not exercise exceptional accesses.
 */
final class NoExceptionalAccess implements ExceptionalAccessRepositoryInterface, ClockInterface, IdGeneratorInterface
{
    /**
     * @return array{self, self, self}
     */
    public static function dependencies(): array
    {
        $none = new self();

        return [$none, $none, $none];
    }

    public function save(ExceptionalAccess $access): void {}

    public function get(ExceptionalAccessId $id): ExceptionalAccess
    {
        throw ExceptionalAccessNotFoundException::withId($id->value());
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
