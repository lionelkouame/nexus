<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Expertise;

/**
 * A version of the deliverable. Its author and its review are not told to the organisation (null).
 */
final readonly class DeliverableDetails
{
    public function __construct(
        public string $id,
        public int $number,
        public string $content,
        public string $sources,
        public string $limits,
        public string $status,
        public \DateTimeImmutable $submittedAt,
        public ?string $authorName,
        public ?string $reviewNote,
    ) {}
}
