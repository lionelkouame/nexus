<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\SubmitSuggestion;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class SubmitSuggestionRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
        public string $title,
        public string $content,
        public string $nature,
        public string $finding,
        public ?string $referenceId = null,
        public ?string $reference = null,
        public ?string $lessonId = null,
        public ?string $applicability = null,
        public ?string $limits = null,
        public ?string $justification = null,
    ) {}
}
