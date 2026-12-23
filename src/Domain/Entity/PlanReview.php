<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\PlanReviewId;
use App\Domain\ValueObject\Improvement\PlanReviewKind;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;

/**
 * A document, an exercise or an exercise review that an organisation decided to review again
 * (LOT 04, § 2): last review, next one, result and what follows. It refers to the item by its name
 * and copies nothing of it.
 */
final class PlanReview
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private ?Text $outcome = null;
    private ?Text $followUp = null;
    private ?Day $nextReviewOn;

    /**
     * @throws InvalidPlanException
     */
    public function __construct(
        private PlanReviewId $id,
        private OrganisationId $organisationId,
        private PlanReviewKind $kind,
        private Label $title,
        private ?Day $lastReviewedOn,
        Day $nextReviewOn,
        private AccountId $createdBy,
        private \DateTimeImmutable $createdAt,
    ) {
        if (true === $lastReviewedOn?->isAfter(Day::of($createdAt))) {
            throw InvalidPlanException::reviewedInTheFuture();
        }
        self::checkNext($nextReviewOn, $createdAt);
        $this->nextReviewOn = $nextReviewOn;
    }

    /**
     * Reviewed today. Without a next day, nothing is planned any more.
     *
     * @throws InvalidPlanException
     */
    public function record(Text $outcome, ?Text $followUp, ?Day $nextReviewOn, \DateTimeImmutable $now): void
    {
        self::checkNext($nextReviewOn, $now);
        $this->outcome = $outcome;
        $this->followUp = $followUp;
        $this->lastReviewedOn = Day::of($now);
        $this->nextReviewOn = $nextReviewOn;
    }

    public function isOverdueAt(\DateTimeImmutable $now): bool
    {
        return true === $this->nextReviewOn?->isBefore(Day::of($now));
    }

    public function id(): PlanReviewId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function kind(): PlanReviewKind
    {
        return $this->kind;
    }

    public function title(): Label
    {
        return $this->title;
    }

    public function lastReviewedOn(): ?Day
    {
        return $this->lastReviewedOn;
    }

    public function nextReviewOn(): ?Day
    {
        return $this->nextReviewOn;
    }

    public function outcome(): ?Text
    {
        return $this->outcome;
    }

    public function followUp(): ?Text
    {
        return $this->followUp;
    }

    public function createdBy(): AccountId
    {
        return $this->createdBy;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @throws InvalidPlanException
     */
    private static function checkNext(?Day $nextReviewOn, \DateTimeImmutable $now): void
    {
        if (true === $nextReviewOn?->isBefore(Day::of($now))) {
            throw InvalidPlanException::nextReviewInThePast();
        }
    }
}
