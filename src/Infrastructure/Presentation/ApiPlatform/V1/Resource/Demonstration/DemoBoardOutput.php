<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration;

use App\Domain\ReadModel\Demonstration\DemoBoard;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\PlanMeasuresOutput;

final readonly class DemoBoardOutput
{
    /**
     * @param list<DemoActionOutput> $actions
     * @param list<DemoReminderOutput> $reminders
     * @param list<array{move: string, day: int}> $history
     * @param list<string> $allowedMoves
     * @param list<DemoGuestOutput> $guests
     */
    public function __construct(
        public bool $fictitious,
        public string $id,
        public string $name,
        public string $referenceOn,
        public int $elapsedDays,
        public string $today,
        public string $referenceState,
        public string $suggestion,
        public bool $helpAsked,
        public array $actions,
        public PlanMeasuresOutput $measures,
        public array $reminders,
        public array $history,
        public array $allowedMoves,
        public bool $manages,
        public array $guests,
    ) {}

    public static function fromReadModel(DemoBoard $board): self
    {
        return new self(
            true,
            $board->id,
            $board->name,
            $board->referenceOn,
            $board->elapsedDays,
            $board->today,
            $board->referenceState,
            $board->suggestion,
            $board->helpAsked,
            array_map(DemoActionOutput::fromReadModel(...), $board->actions),
            PlanMeasuresOutput::fromReadModel($board->measures),
            array_map(DemoReminderOutput::fromReadModel(...), $board->reminders),
            $board->history,
            $board->allowedMoves,
            $board->manages,
            array_map(DemoGuestOutput::fromReadModel(...), $board->guests),
        );
    }
}
