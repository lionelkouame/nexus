<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\ReexamineSuggestion;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ReexamineSuggestionRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $suggestionId,
        public string $changeId,
        public string $evolution,
        public string $outcome,
        public string $reason,
        public ?string $reviewOn = null,
    ) {}
}
