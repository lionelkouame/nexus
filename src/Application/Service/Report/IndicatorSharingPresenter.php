<?php

declare(strict_types=1);

namespace App\Application\Service\Report;

use App\Domain\Entity\Organisation;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\IndicatorSharingRepositoryInterface;
use App\Domain\ReadModel\Report\IndicatorDecisionDetails;
use App\Domain\ReadModel\Report\IndicatorSharing;
use App\Domain\ValueObject\Report\SharedIndicator;

/**
 * Presents the choices of an organisation to its representatives.
 */
final readonly class IndicatorSharingPresenter
{
    public function __construct(
        private IndicatorSharingRepositoryInterface $sharing,
        private AccountRepositoryInterface $accounts,
    ) {}

    /**
     * @throws AccountNotFoundException
     */
    public function of(Organisation $organisation): IndicatorSharing
    {
        $levels = array_fill_keys(array_column(SharedIndicator::cases(), 'value'), null);
        $decisions = [];
        foreach ($this->sharing->decisionsOf($organisation->id()) as $decision) {
            $levels[$decision->indicator()->value] = $decision->level()->value;
            array_unshift($decisions, new IndicatorDecisionDetails($decision->indicator()->value, $decision->level()->value, $this->accounts->get($decision->decidedBy())->displayName()->value(), $decision->decidedAt()));
        }

        return new IndicatorSharing($organisation->id()->value(), $organisation->name()->value(), $levels, $decisions);
    }
}
