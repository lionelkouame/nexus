<?php

declare(strict_types=1);

namespace App\Application\Service\Security;

use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\ExceptionalAccessRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ReadModel\ExceptionalAccess\ExceptionalAccessDetails;

/**
 * Builds the read model of an exceptional access, with the names and the trace of its uses.
 */
final readonly class ExceptionalAccessPresenter
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private StructureRepositoryInterface $structures,
        private ExceptionalAccessRepositoryInterface $exceptionalAccesses,
        private ClockInterface $clock,
    ) {}

    /**
     * @throws AccountNotFoundException
     * @throws StructureNotFoundException
     */
    public function present(ExceptionalAccess $access): ExceptionalAccessDetails
    {
        $decidedBy = $access->decidedBy();

        return ExceptionalAccessDetails::of(
            $access,
            $this->accounts->get($access->beneficiaryId()),
            $this->structures->get($access->structureId()),
            null === $decidedBy ? null : $this->accounts->get($decidedBy),
            $this->exceptionalAccesses->usesOf($access->id()),
            $this->clock->now(),
        );
    }
}
