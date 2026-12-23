<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Expertise;

/**
 * A request in a list. The name of the organisation is null when it is not shared with the reader.
 */
final readonly class ExpertiseSummary
{
    public function __construct(
        public string $id,
        public string $subject,
        public ?string $organisationName,
        public string $status,
        public string $wishedOn,
        public bool $late,
        public \DateTimeImmutable $submittedAt,
    ) {}
}
