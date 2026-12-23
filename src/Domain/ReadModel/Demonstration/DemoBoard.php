<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Demonstration;

use App\Domain\ReadModel\Improvement\PlanMeasures;

/**
 * The fictitious game as it stands on its own day. None of it is an established fact.
 */
final readonly class DemoBoard
{
    /**
     * @param string                              $referenceState unverified_signal, validated, reexamined
     * @param string                              $suggestion     undecided, postponed, accepted, refused
     * @param list<DemoAction>                    $actions
     * @param list<DemoReminder>                  $reminders
     * @param list<array{move: string, day: int}> $history
     * @param list<string>                        $allowedMoves
     * @param list<DemoGuestDetails>              $guests         for those who manage the demonstration
     */
    public function __construct(
        public string $id,
        public string $structureId,
        public string $name,
        public string $referenceOn,
        public int $elapsedDays,
        public string $today,
        public string $referenceState,
        public string $suggestion,
        public bool $helpAsked,
        public array $actions,
        public PlanMeasures $measures,
        public array $reminders,
        public array $history,
        public array $allowedMoves,
        public bool $manages,
        public array $guests,
    ) {}
}
