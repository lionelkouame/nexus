<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use App\Domain\ReadModel\Expertise\ExpertiseSummary;

final readonly class ExpertiseSummaryOutput
{
    public function __construct(
        public string $id,
        public string $subject,
        public ?string $organisationName,
        public string $status,
        public string $wishedOn,
        public bool $late,
        public string $submittedAt,
    ) {}

    public static function fromReadModel(ExpertiseSummary $request): self
    {
        return new self(
            $request->id,
            $request->subject,
            $request->organisationName,
            $request->status,
            $request->wishedOn,
            $request->late,
            $request->submittedAt->format(\DATE_ATOM),
        );
    }
}
