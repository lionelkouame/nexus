<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\PlanSuggestionDetails;

final readonly class PlanSuggestionOutput
{
    /**
     * @param list<PlanEventOutput> $history
     * @param list<PlanReminderOutput> $reminders
     * @param list<PlanEvolutionOutput> $evolutions
     */
    public function __construct(
        public string $id,
        public string $organisationId,
        public string $origin,
        public string $title,
        public string $content,
        public string $nature,
        public string $finding,
        public ?string $reference,
        public ?string $publishedOn,
        public ?string $applicability,
        public ?string $limits,
        public ?string $justification,
        public string $status,
        public ?string $decisionReason,
        public ?string $reviewOn,
        public string $submittedByName,
        public string $submittedAt,
        public array $history,
        public array $reminders,
        public array $evolutions,
    ) {}

    public static function fromReadModel(PlanSuggestionDetails $suggestion): self
    {
        return new self(
            $suggestion->id,
            $suggestion->organisationId,
            $suggestion->origin,
            $suggestion->title,
            $suggestion->content,
            $suggestion->nature,
            $suggestion->finding,
            $suggestion->reference,
            $suggestion->publishedOn,
            $suggestion->applicability,
            $suggestion->limits,
            $suggestion->justification,
            $suggestion->status,
            $suggestion->decisionReason,
            $suggestion->reviewOn,
            $suggestion->submittedByName,
            $suggestion->submittedAt->format(\DATE_ATOM),
            array_map(PlanEventOutput::fromReadModel(...), $suggestion->history),
            array_map(PlanReminderOutput::fromReadModel(...), $suggestion->reminders),
            array_map(PlanEvolutionOutput::fromReadModel(...), $suggestion->evolutions),
        );
    }
}
