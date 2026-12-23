<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use App\Domain\ReadModel\Organisation\EligibilityCriterionDetails;

final readonly class EligibilityCriterionOutput
{
    public function __construct(
        public string $id,
        public string $label,
        public ?bool $met,
        public ?string $reference,
        public ?string $validUntil,
        public ?string $checkedAt,
    ) {}

    public static function fromReadModel(EligibilityCriterionDetails $criterion): self
    {
        return new self(
            $criterion->id,
            $criterion->label,
            $criterion->met,
            $criterion->reference,
            $criterion->validUntil,
            $criterion->checkedAt?->format(\DATE_ATOM),
        );
    }
}
