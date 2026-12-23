<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Organisation;

/**
 * The administrative record of an organisation, for the association that admits it. It never shows
 * the content of the private space.
 */
final readonly class OrganisationRecord
{
    /**
     * @param string                            $eligibility what was decided: not_decided, eligible or not_eligible
     * @param bool                              $eligible    whether the decision applies today: decided, and every condition still met
     * @param list<string>                      $missing     not_admitted, no_representative, no_criteria, criteria_not_met
     * @param list<EligibilityCriterionDetails> $criteria
     * @param list<OrganisationAccessDetails>   $accesses
     * @param list<OrganisationEventDetails>    $history
     * @param bool                              $administers whether the reader administers the structure
     * @param bool                              $decides     whether the reader holds the power to decide the eligibility
     */
    public function __construct(
        public string $id,
        public string $structureId,
        public string $name,
        public string $legalIdentifier,
        public string $status,
        public ?string $agreementReference,
        public string $eligibility,
        public bool $eligible,
        public array $missing,
        public array $criteria,
        public array $accesses,
        public array $history,
        public bool $administers,
        public bool $decides,
        public bool $fictitious,
    ) {}
}
