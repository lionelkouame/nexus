<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\ReportSourceChange;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ReportSourceChangeRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $sourceId,
        public string $nature,
        public string $reference,
        public string $summary,
        public ?string $limits = null,
        public ?string $publishedOn = null,
        public ?string $inForceOn = null,
        public ?string $appliesOn = null,
        public ?string $transposedBy = null,
    ) {}
}
