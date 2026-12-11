<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Entity\ExceptionalAccessUse;
use App\Domain\Exception\ExceptionalAccess\ExceptionalAccessNotFoundException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;
use App\Domain\ValueObject\Structure\StructureId;

interface ExceptionalAccessRepositoryInterface
{
    public function save(ExceptionalAccess $access): void;

    /**
     * @throws ExceptionalAccessNotFoundException
     */
    public function get(ExceptionalAccessId $id): ExceptionalAccess;

    /**
     * The access in force for this account in this structure, if any.
     */
    public function activeFor(AccountId $accountId, StructureId $structureId, \DateTimeImmutable $now): ?ExceptionalAccess;

    /**
     * Most recent request first.
     *
     * @return list<ExceptionalAccess>
     */
    public function all(): array;

    public function addUse(ExceptionalAccessUse $use): void;

    /**
     * When the access was used, most recent first.
     *
     * @return list<\DateTimeImmutable>
     */
    public function usesOf(ExceptionalAccessId $id): array;
}
