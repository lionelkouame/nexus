<?php

declare(strict_types=1);

namespace App\Application\Service\Ai;

use App\Domain\Entity\Account;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\AiUsageRepositoryInterface;
use App\Domain\ReadModel\Ai\AiUsageReport;
use App\Domain\ReadModel\Ai\UsageEntry;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The AI budget and usage log of a structure.
 */
final readonly class UsageReporter
{
    public function __construct(
        private AiUsageRepositoryInterface $usages,
        private AccountRepositoryInterface $accounts,
        private UsageMeter $meter,
    ) {}

    /**
     * @throws AccountNotFoundException
     */
    public function report(Account $reader, StructureId $structureId): AiUsageReport
    {
        $names = [];
        $log = [];
        foreach ($this->usages->logOf($structureId) as $usage) {
            $accountId = $usage->accountId()->value();
            $names[$accountId] ??= $this->accounts->get($usage->accountId())->displayName()->value();
            $log[] = new UsageEntry($usage->createdAt(), $names[$accountId], $usage->purpose()->value(), $usage->provider()->value(), $usage->units()->value());
        }
        $used = $this->meter->usedThisMonth($structureId);
        $budget = $this->usages->findBudget($structureId);
        $monthly = $budget?->monthlyUnits()->value() ?? 0;

        return new AiUsageReport($structureId->value(), $monthly, $used, max(0, $monthly - $used), $log, $reader->isPlatformAdmin() && $reader->hasSecondFactor(), $budget?->isEnabled() ?? false);
    }
}
