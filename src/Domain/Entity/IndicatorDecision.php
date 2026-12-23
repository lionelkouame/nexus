<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Report\IndicatorDecisionId;
use App\Domain\ValueObject\Report\SharedIndicator;
use App\Domain\ValueObject\Report\SharingLevel;

/**
 * The decision of an organisation to share an indicator, or not to any more. Written once, never
 * changed: the last one counts, at once.
 */
final class IndicatorDecision
{
    public function __construct(
        private IndicatorDecisionId $id,
        private OrganisationId $organisationId,
        private SharedIndicator $indicator,
        private SharingLevel $level,
        private AccountId $decidedBy,
        private \DateTimeImmutable $decidedAt,
    ) {}

    public function id(): IndicatorDecisionId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function indicator(): SharedIndicator
    {
        return $this->indicator;
    }

    public function level(): SharingLevel
    {
        return $this->level;
    }

    public function decidedBy(): AccountId
    {
        return $this->decidedBy;
    }

    public function decidedAt(): \DateTimeImmutable
    {
        return $this->decidedAt;
    }
}
