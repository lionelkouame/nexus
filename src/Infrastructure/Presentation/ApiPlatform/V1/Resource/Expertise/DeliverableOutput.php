<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use App\Domain\ReadModel\Expertise\DeliverableDetails;

final readonly class DeliverableOutput
{
    public function __construct(
        public string $id,
        public int $number,
        public string $content,
        public string $sources,
        public string $limits,
        public string $status,
        public string $submittedAt,
        public ?string $authorName,
        public ?string $reviewNote,
    ) {}

    public static function fromReadModel(DeliverableDetails $deliverable): self
    {
        return new self(
            $deliverable->id,
            $deliverable->number,
            $deliverable->content,
            $deliverable->sources,
            $deliverable->limits,
            $deliverable->status,
            $deliverable->submittedAt->format(\DATE_ATOM),
            $deliverable->authorName,
            $deliverable->reviewNote,
        );
    }
}
