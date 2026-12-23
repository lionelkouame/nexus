<?php

declare(strict_types=1);

namespace App\Application\Service\Improvement;

use App\Domain\Entity\PlanReexamination;
use App\Domain\Entity\SourceChange;
use App\Domain\Entity\WatchedSource;
use App\Domain\ValueObject\Improvement\EvolutionKind;

/**
 * One evolution of the reference behind a suggestion, with the last decision made about it.
 */
final readonly class PlanEvolution
{
    public function __construct(
        public EvolutionKind $kind,
        public SourceChange $change,
        public WatchedSource $source,
        public ?PlanReexamination $decision,
        public bool $pending,
    ) {}
}
