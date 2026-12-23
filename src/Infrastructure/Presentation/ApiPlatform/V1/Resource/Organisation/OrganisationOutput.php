<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use App\Domain\ReadModel\Organisation\OrganisationRecord;

/**
 * The administrative record of an organisation; nothing of the content of its space.
 */
final readonly class OrganisationOutput
{
    /**
     * @param list<string> $missing
     * @param list<EligibilityCriterionOutput> $criteria
     * @param list<OrganisationAccessOutput> $accesses
     * @param list<OrganisationEventOutput> $history
     */
    public function __construct(
        public string $id,
        public string $structureId,
        public string $name,
        public string $legalIdentifier,
        public bool $fictitious,
        public string $status,
        public ?string $agreementReference,
        public string $eligibility,
        public bool $eligible,
        public array $missing,
        public array $criteria,
        public array $accesses,
        public array $history,
    ) {}

    public static function fromReadModel(OrganisationRecord $organisation): self
    {
        return new self(
            $organisation->id,
            $organisation->structureId,
            $organisation->name,
            $organisation->legalIdentifier,
            $organisation->fictitious,
            $organisation->status,
            $organisation->agreementReference,
            $organisation->eligibility,
            $organisation->eligible,
            $organisation->missing,
            array_map(EligibilityCriterionOutput::fromReadModel(...), $organisation->criteria),
            array_map(OrganisationAccessOutput::fromReadModel(...), $organisation->accesses),
            array_map(OrganisationEventOutput::fromReadModel(...), $organisation->history),
        );
    }
}
