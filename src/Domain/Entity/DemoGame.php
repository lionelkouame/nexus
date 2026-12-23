<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Demonstration\InvalidDemoException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Demonstration\DemoGameId;
use App\Domain\ValueObject\Demonstration\DemoMoveKind;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * A fictitious game (LOT 04, § 8): its own reference date, its own clock, and the decisions taken in
 * it. Everything shown is worked out from them. It holds no real organisation, plan nor person, and
 * resetting it erases the game only.
 */
final class DemoGame
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private int $elapsedDays = 0;

    /** @var list<array{move: string, day: int}> */
    private array $moves = [];

    public function __construct(
        private DemoGameId $id,
        private StructureId $structureId,
        private Label $name,
        private Day $referenceOn,
        private AccountId $createdBy,
        private \DateTimeImmutable $createdAt,
    ) {}

    /**
     * Time moves only when someone asks for it.
     *
     * @throws InvalidDemoException
     */
    public function advance(int $days): void
    {
        if ($days < 1 || $days > 60 || $this->elapsedDays + $days > 365) {
            throw InvalidDemoException::days();
        }
        $this->elapsedDays += $days;
    }

    /**
     * @throws InvalidDemoException
     */
    public function play(DemoMoveKind $move): void
    {
        if (!\in_array($move, $this->allowedMoves(), true)) {
            throw InvalidDemoException::moveNotAllowed();
        }
        $this->moves[] = ['move' => $move->value, 'day' => $this->elapsedDays];
    }

    public function reset(): void
    {
        $this->elapsedDays = 0;
        $this->moves = [];
    }

    /**
     * @return list<DemoMoveKind>
     */
    public function allowedMoves(): array
    {
        $played = array_map(static fn (array $move): DemoMoveKind => DemoMoveKind::from($move['move']), $this->moves);

        return array_values(array_filter(DemoMoveKind::cases(), static fn (DemoMoveKind $kind): bool => $kind->isAllowedAfter($played)));
    }

    /**
     * The day a decision was taken, counted from the reference date; null while it was not.
     */
    public function dayOf(DemoMoveKind $kind): ?int
    {
        foreach ($this->moves as $move) {
            if ($kind->value === $move['move']) {
                return $move['day'];
            }
        }

        return null;
    }

    /**
     * @return list<array{move: string, day: int}>
     */
    public function moves(): array
    {
        return $this->moves;
    }

    /**
     * The day so many days after the reference date.
     */
    public function dayAt(int $days): Day
    {
        return Day::of(new \DateTimeImmutable($this->referenceOn->value())->modify(\sprintf('%+d days', $days)));
    }

    public function id(): DemoGameId
    {
        return $this->id;
    }

    public function structureId(): StructureId
    {
        return $this->structureId;
    }

    public function name(): Label
    {
        return $this->name;
    }

    public function referenceOn(): Day
    {
        return $this->referenceOn;
    }

    public function elapsedDays(): int
    {
        return $this->elapsedDays;
    }

    public function createdBy(): AccountId
    {
        return $this->createdBy;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
