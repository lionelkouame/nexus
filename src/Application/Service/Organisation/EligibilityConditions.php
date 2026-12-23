<?php

declare(strict_types=1);

namespace App\Application\Service\Organisation;

use App\Domain\Entity\EligibilityCriterion;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ReadModel\Organisation\EligibilityCriterionDetails;
use App\Domain\ValueObject\Organisation\EligibilityDecision;

/**
 * The conditions of the eligibility to ADESS Global Crisis (requirement GC-01), read today: the
 * organisation is admitted, has a representative in place, and meets every criterion set by the
 * structure. Meeting them all decides nothing: a person does.
 */
final readonly class EligibilityConditions
{
    public function __construct(
        private OrganisationRepositoryInterface $organisations,
        private ClockInterface $clock,
    ) {}

    /**
     * @return list<string> not_admitted, no_representative, no_criteria, criteria_not_met
     */
    public function missing(Organisation $organisation): array
    {
        $now = $this->clock->now();
        $criteria = $this->criteria($organisation);
        $missing = [];
        if (!$organisation->isAdmitted()) {
            $missing[] = 'not_admitted';
        }
        if (!array_any($this->organisations->accessesOf($organisation->id()), static fn (OrganisationAccess $access): bool => $access->isRepresentative() && $access->isInForceAt($now))) {
            $missing[] = 'no_representative';
        }
        if ([] === $criteria) {
            $missing[] = 'no_criteria';
        } elseif (array_any($criteria, static fn (EligibilityCriterionDetails $criterion): bool => true !== $criterion->met)) {
            $missing[] = 'criteria_not_met';
        }

        return $missing;
    }

    /**
     * Whether the decision applies today: taken, and every condition still met.
     */
    public function isEligible(Organisation $organisation): bool
    {
        return EligibilityDecision::Eligible === $organisation->eligibility() && [] === $this->missing($organisation);
    }

    /**
     * @return list<EligibilityCriterionDetails> the criteria of the structure, with their last verification
     */
    public function criteria(Organisation $organisation): array
    {
        $last = [];
        foreach ($this->organisations->checksOf($organisation->id()) as $check) {
            $last[$check->criterionId()->value()] ??= $check;
        }
        $now = $this->clock->now();

        return array_map(static fn (EligibilityCriterion $criterion): EligibilityCriterionDetails => EligibilityCriterionDetails::of($criterion, $last[$criterion->id()->value()] ?? null, $now), $this->organisations->criteriaOf($organisation->structureId()));
    }
}
