<?php

declare(strict_types=1);

namespace App\Application\Service\Security;

use App\Domain\Entity\Account;
use App\Domain\Entity\Delegation;
use App\Domain\Entity\Mandate;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Mandate\MandateNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\MandateRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Mandate\Power;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * Who holds a power in a structure (complement of 14 December 2026, Q1 and Q2): the holder of a
 * mandate in force that gives it, or a person they expressly delegated it to. A technical role
 * (administering the platform or the structure) never gives one. Shared by the use cases (ADR 0012).
 */
final readonly class CompetentAuthority
{
    public function __construct(
        private MandateRepositoryInterface $mandates,
        private AccountRepositoryInterface $accounts,
        private ClockInterface $clock,
    ) {}

    /**
     * The title under which the account holds the power in the structure today, kept with the
     * decisions it takes: "mandate:<function>" or "delegation:<id>". Null when it does not hold it.
     */
    public function titleOf(Account $account, StructureId $structureId, Power $power): ?string
    {
        $mandate = $this->mandateGiving($account, $structureId, $power);
        if (null !== $mandate) {
            return 'mandate:'.$mandate->function()->value;
        }
        $now = $this->clock->now();
        foreach ($this->mandates->delegationsTo($account->id()) as $delegation) {
            if ($delegation->structureId()->equals($structureId) && $power === $delegation->power() && $this->isEffective($delegation, $now)) {
                return 'delegation:'.$delegation->id()->value();
            }
        }

        return null;
    }

    public function holds(Account $account, StructureId $structureId, Power $power): bool
    {
        return null !== $this->titleOf($account, $structureId, $power);
    }

    /**
     * Exercising a power is a privileged access: it takes an active second factor.
     *
     * @return string the title under which the account holds the power
     *
     * @throws ActionNotAllowedException
     */
    public function require(Account $account, StructureId $structureId, Power $power): string
    {
        $title = $this->titleOf($account, $structureId, $power) ?? throw ActionNotAllowedException::competentAuthorityOnly();
        if (!$account->hasSecondFactor()) {
            throw ActionNotAllowedException::secondFactorRequired();
        }

        return $title;
    }

    /**
     * The mandate through which the account holds the power itself, and may therefore delegate it.
     */
    public function mandateGiving(Account $account, StructureId $structureId, Power $power): ?Mandate
    {
        $now = $this->clock->now();
        foreach ($this->mandates->ofAccount($account->id()) as $mandate) {
            if ($mandate->structureId()->equals($structureId) && $mandate->confers($power, $now)) {
                return $mandate;
            }
        }

        return null;
    }

    /**
     * Whether an active account holds the power in the structure. Without one, what the power
     * conditions stays closed.
     */
    public function existsFor(StructureId $structureId, Power $power): bool
    {
        $now = $this->clock->now();
        foreach ($this->mandates->ofStructure($structureId) as $mandate) {
            if ($mandate->confers($power, $now) && $this->isActive($mandate->accountId())) {
                return true;
            }
        }
        foreach ($this->mandates->delegationsOfStructure($structureId) as $delegation) {
            if ($power === $delegation->power() && $this->isEffective($delegation, $now) && $this->isActive($delegation->delegateId())) {
                return true;
            }
        }

        return false;
    }

    /**
     * Structures where the account holds the power today.
     *
     * @return list<StructureId>
     */
    public function structuresOf(Account $account, Power $power): array
    {
        $now = $this->clock->now();
        $structures = [];
        foreach ($this->mandates->ofAccount($account->id()) as $mandate) {
            if ($mandate->confers($power, $now)) {
                $structures[$mandate->structureId()->value()] = $mandate->structureId();
            }
        }
        foreach ($this->mandates->delegationsTo($account->id()) as $delegation) {
            if ($power === $delegation->power() && $this->isEffective($delegation, $now)) {
                $structures[$delegation->structureId()->value()] = $delegation->structureId();
            }
        }

        return array_values($structures);
    }

    /**
     * Whether the account holds any power today, by mandate or by delegation: a privileged access.
     */
    public function holdsAnyPower(Account $account): bool
    {
        foreach (Power::cases() as $power) {
            if ([] !== $this->structuresOf($account, $power)) {
                return true;
            }
        }

        return false;
    }

    /**
     * A delegation is effective in its period, while not revoked, and as long as the mandate it
     * comes from still gives the power.
     */
    public function isEffective(Delegation $delegation, \DateTimeImmutable $now): bool
    {
        if (!$delegation->isInForceAt($now)) {
            return false;
        }
        try {
            return $this->mandates->get($delegation->mandateId())->confers($delegation->power(), $now);
        } catch (MandateNotFoundException) {
            return false;
        }
    }

    private function isActive(AccountId $accountId): bool
    {
        try {
            return $this->accounts->get($accountId)->isActive();
        } catch (AccountNotFoundException) {
            return false;
        }
    }
}
