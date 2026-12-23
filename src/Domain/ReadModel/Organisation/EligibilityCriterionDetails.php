<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Organisation;

use App\Domain\Entity\EligibilityCriterion;
use App\Domain\Entity\OrganisationCheck;

/**
 * An eligibility criterion of a structure and, for one organisation, its last verification.
 */
final readonly class EligibilityCriterionDetails
{
    /**
     * @param bool|null $met null when it was never verified
     */
    public function __construct(
        public string $id,
        public string $label,
        public ?bool $met = null,
        public ?string $reference = null,
        public ?string $validUntil = null,
        public ?\DateTimeImmutable $checkedAt = null,
    ) {}

    public static function of(EligibilityCriterion $criterion, ?OrganisationCheck $check, \DateTimeImmutable $now): self
    {
        return new self($criterion->id()->value(), $criterion->label()->value(), $check?->isMetAt($now), $check?->reference()->value(), $check?->validUntil()?->value(), $check?->checkedAt());
    }
}
