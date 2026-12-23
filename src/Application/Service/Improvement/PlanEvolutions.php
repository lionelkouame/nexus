<?php

declare(strict_types=1);

namespace App\Application\Service\Improvement;

use App\Domain\Entity\PlanReexamination;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Entity\SourceChange;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\Watch\SourceChangeNotFoundException;
use App\Domain\Exception\Watch\WatchedSourceNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Improvement\ActionCompletion;
use App\Domain\ValueObject\Improvement\EvolutionKind;
use App\Domain\ValueObject\Improvement\PlanActionStatus;
use App\Domain\ValueObject\Improvement\PlanSuggestionStatus;
use App\Domain\ValueObject\Watch\ChangeNature;
use App\Domain\ValueObject\Watch\ChangeStatus;

/**
 * What became of the references behind the suggestions of a plan (LOT 04, § 4). It is worked out
 * here, in the private space, each time it is read: the watch of the association is only read, and
 * learns neither which organisations nor which actions are concerned. Nothing is reopened by itself.
 */
final readonly class PlanEvolutions
{
    public function __construct(
        private WatchedSourceRepositoryInterface $sources,
        private ImprovementPlanRepositoryInterface $plans,
        private ClockInterface $clock,
    ) {}

    /**
     * @return list<PlanEvolution>
     */
    public function of(PlanSuggestion $suggestion): array
    {
        $changeId = $suggestion->sourceChangeId();
        if (null === $changeId || !$this->isFollowed($suggestion)) {
            return [];
        }
        try {
            $reference = $this->sources->getChange($changeId);
            $source = $this->sources->get($reference->sourceId());
        } catch (SourceChangeNotFoundException|WatchedSourceNotFoundException) {
            return [];
        }
        $evolutions = [];
        foreach ($this->kinds($reference) as [$kind, $change]) {
            $decision = array_find(array_reverse($this->plans->reexaminationsOf($suggestion->id())), static fn (PlanReexamination $made): bool => $made->evolution() === $kind && $made->changeId()->equals($change->id()));
            $evolutions[] = new PlanEvolution($kind, $change, $source, $decision, true !== $decision?->holdsAt($this->clock->now()));
        }

        return $evolutions;
    }

    /**
     * @throws InvalidPlanException when this evolution is not to be examined
     */
    public function pending(PlanSuggestion $suggestion, string $changeId, string $kind): PlanEvolution
    {
        return array_find($this->of($suggestion), static fn (PlanEvolution $evolution): bool => $evolution->pending && $evolution->change->id()->value() === $changeId && $evolution->kind->value === $kind) ?? throw InvalidPlanException::unknownEvolution();
    }

    /**
     * A suggestion refused or withdrawn, or whose action was given up, is not concerned any more.
     */
    private function isFollowed(PlanSuggestion $suggestion): bool
    {
        if (PlanSuggestionStatus::Accepted !== $suggestion->status()) {
            return $suggestion->status()->isDecidable();
        }
        $action = $this->plans->findActionOf($suggestion->id());

        return null !== $action && (PlanActionStatus::Closed !== $action->status() || ActionCompletion::None !== $action->completion());
    }

    /**
     * @return list<array{EvolutionKind, SourceChange}>
     */
    private function kinds(SourceChange $reference): array
    {
        $kinds = [];
        $replaced = false;
        foreach ($this->sources->changesOf($reference->sourceId()) as $change) {
            if ($change->id()->equals($reference->id())) {
                continue;
            }
            $later = $change->number() > $reference->number();
            $kind = match ($change->status()) {
                ChangeStatus::Active => EvolutionKind::Replaced,
                ChangeStatus::Validated => $later ? (ChangeNature::Repeal === $change->nature() ? EvolutionKind::Repealed : EvolutionKind::Signal) : null,
                ChangeStatus::ToVerify => $later ? EvolutionKind::Signal : null,
                default => null,
            };
            if (null !== $kind) {
                $kinds[] = [$kind, $change];
                $replaced = $replaced || EvolutionKind::Replaced === $kind;
            }
        }
        if (!$replaced && ChangeStatus::Active !== $reference->status()) {
            $kinds[] = [EvolutionKind::NoLongerValid, $reference];
        }

        return $kinds;
    }
}
