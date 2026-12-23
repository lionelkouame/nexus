<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\EligibilityCriterionId;
use App\Domain\ValueObject\Organisation\OrganisationCheckId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;

/**
 * The verification of one eligibility criterion for one organisation, from a proof whose reference
 * is kept. Written once: a new verification replaces it without erasing it.
 */
final class OrganisationCheck
{
    public function __construct(
        private OrganisationCheckId $id,
        private OrganisationId $organisationId,
        private EligibilityCriterionId $criterionId,
        private bool $met,
        private Label $reference,
        private ?Day $validUntil,
        private AccountId $checkedBy,
        private \DateTimeImmutable $checkedAt,
    ) {}

    /**
     * Met, and still valid.
     */
    public function isMetAt(\DateTimeImmutable $now): bool
    {
        return $this->met && (null === $this->validUntil || !$this->validUntil->isBefore(Day::of($now)));
    }

    public function id(): OrganisationCheckId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function criterionId(): EligibilityCriterionId
    {
        return $this->criterionId;
    }

    public function reference(): Label
    {
        return $this->reference;
    }

    public function validUntil(): ?Day
    {
        return $this->validUntil;
    }

    public function checkedBy(): AccountId
    {
        return $this->checkedBy;
    }

    public function checkedAt(): \DateTimeImmutable
    {
        return $this->checkedAt;
    }
}
