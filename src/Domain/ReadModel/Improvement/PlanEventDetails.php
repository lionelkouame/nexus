<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Improvement;

/**
 * One line of the history of a suggestion or of an action.
 */
final readonly class PlanEventDetails
{
    public function __construct(
        public string $kind,
        public ?string $note,
        public string $actorName,
        public \DateTimeImmutable $occurredAt,
    ) {}
}
