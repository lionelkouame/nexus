<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanReviewDetails;

final readonly class PlanReviewOutput
{
    /**
     * @param list<PlanReminderOutput> $reminders
     * @param list<PlanEventOutput> $history
     */
    public function __construct(
        public string $id,
        public string $organisationId,
        public string $kind,
        public string $title,
        public ?string $lastReviewedOn,
        public ?string $nextReviewOn,
        public ?string $outcome,
        public ?string $followUp,
        public bool $overdue,
        public array $reminders,
        public array $history,
    ) {}

    public static function fromReadModel(PlanReviewDetails $review): self
    {
        return new self(
            $review->id,
            $review->organisationId,
            $review->kind,
            $review->title,
            $review->lastReviewedOn,
            $review->nextReviewOn,
            $review->outcome,
            $review->followUp,
            $review->overdue,
            array_map(PlanReminderOutput::fromReadModel(...), $review->reminders),
            array_map(PlanEventOutput::fromReadModel(...), $review->history),
        );
    }
}
