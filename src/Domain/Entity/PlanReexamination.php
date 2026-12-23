<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\EvolutionKind;
use App\Domain\ValueObject\Improvement\PlanReexaminationId;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Improvement\ReexaminationOutcome;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\SourceChangeId;

/**
 * What a representative decided about one evolution of the reference behind a suggestion (LOT 04,
 * § 4). Written once, never changed: a later decision is another one.
 */
final class PlanReexamination
{
    /**
     * @throws InvalidPlanException when it is postponed without a day to come
     */
    public function __construct(
        private PlanReexaminationId $id,
        private OrganisationId $organisationId,
        private PlanSuggestionId $suggestionId,
        private SourceChangeId $changeId,
        private EvolutionKind $evolution,
        private ReexaminationOutcome $outcome,
        private Text $reason,
        private ?Day $reviewOn,
        private AccountId $decidedBy,
        private \DateTimeImmutable $decidedAt,
    ) {
        if (ReexaminationOutcome::Postpone !== $outcome) {
            $this->reviewOn = null;
        } elseif (null === $reviewOn || !$reviewOn->isAfter(Day::of($decidedAt))) {
            throw InvalidPlanException::reviewDateRequired();
        }
    }

    /**
     * The decision holds, or the day set to come back to it has not come yet.
     */
    public function holdsAt(\DateTimeImmutable $now): bool
    {
        return null === $this->reviewOn || $this->reviewOn->isAfter(Day::of($now));
    }

    public function id(): PlanReexaminationId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function suggestionId(): PlanSuggestionId
    {
        return $this->suggestionId;
    }

    public function changeId(): SourceChangeId
    {
        return $this->changeId;
    }

    public function evolution(): EvolutionKind
    {
        return $this->evolution;
    }

    public function outcome(): ReexaminationOutcome
    {
        return $this->outcome;
    }

    public function reason(): Text
    {
        return $this->reason;
    }

    public function reviewOn(): ?Day
    {
        return $this->reviewOn;
    }

    public function decidedBy(): AccountId
    {
        return $this->decidedBy;
    }

    public function decidedAt(): \DateTimeImmutable
    {
        return $this->decidedAt;
    }
}
