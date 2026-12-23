<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\ListStructureOrganisations;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Organisation\EligibilityCriterionDetails;
use App\Domain\ReadModel\Organisation\OrganisationRecord;

final readonly class ListStructureOrganisationsResponse implements UseCaseResponseInterface
{
    /**
     * @param list<OrganisationRecord>          $readModel
     * @param list<EligibilityCriterionDetails> $criteria    those in use in the structure
     * @param bool                              $administers whether the actor administers the structure
     * @param bool                              $decides     whether the actor sets the criteria and decides the eligibility
     */
    public function __construct(
        public array $readModel,
        public array $criteria,
        public bool $administers,
        public bool $decides,
    ) {}
}
