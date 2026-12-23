<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\DecidePlanSuggestion;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class DecidePlanSuggestionRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $suggestionId,
        public string $decision,
        public ?string $reason = null,
        public ?string $reviewOn = null,
        public ?string $responsible = null,
        public ?string $dueOn = null,
        public ?string $expectedProof = null,
        public ?string $relatedItem = null,
    ) {}
}
