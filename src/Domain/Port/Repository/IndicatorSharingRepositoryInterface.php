<?php

declare(strict_types=1);

namespace App\Domain\Port\Repository;

use App\Domain\Entity\IndicatorDecision;
use App\Domain\ValueObject\Organisation\OrganisationId;

/**
 * What each organisation decided to share, indicator by indicator.
 */
interface IndicatorSharingRepositoryInterface
{
    public function add(IndicatorDecision $decision): void;

    /**
     * @return list<IndicatorDecision> from the oldest
     */
    public function decisionsOf(OrganisationId $organisationId): array;
}
