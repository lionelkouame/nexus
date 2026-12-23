<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\EligibilityCriterionId;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * A condition that the competent authority of a structure sets for an organisation to be eligible
 * to ADESS Global Crisis. None exists by default, and no organisation is eligible without any.
 */
final class EligibilityCriterion
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private bool $active = true;

    public function __construct(
        private EligibilityCriterionId $id,
        private StructureId $structureId,
        private Label $label,
        private AccountId $setBy,
        private \DateTimeImmutable $setAt,
    ) {}

    /**
     * @throws InvalidOrganisationException when it is already retired
     */
    public function retire(): void
    {
        if (!$this->active) {
            throw InvalidOrganisationException::criterionRetired();
        }
        $this->active = false;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function id(): EligibilityCriterionId
    {
        return $this->id;
    }

    public function structureId(): StructureId
    {
        return $this->structureId;
    }

    public function label(): Label
    {
        return $this->label;
    }

    public function setBy(): AccountId
    {
        return $this->setBy;
    }

    public function setAt(): \DateTimeImmutable
    {
        return $this->setAt;
    }
}
