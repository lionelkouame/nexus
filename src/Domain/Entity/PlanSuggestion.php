<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Exercise\LessonId;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Improvement\PlanSuggestionStatus;
use App\Domain\ValueObject\Improvement\SuggestionBasis;
use App\Domain\ValueObject\Improvement\SuggestionFinding;
use App\Domain\ValueObject\Improvement\SuggestionNature;
use App\Domain\ValueObject\Improvement\SuggestionOrigin;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\SourceChangeId;

/**
 * A suggestion in the private space of an organisation (LOT 04, § 1). The organisation decides what
 * becomes of it, and an accepted one gives an action of its plan. Nothing happens by silence.
 */
final class PlanSuggestion
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private SuggestionNature $nature;
    private SuggestionFinding $finding;
    private ?Label $reference;
    private ?Day $publishedOn;
    private ?SourceChangeId $sourceChangeId;
    private ?LessonId $lessonId;
    private ?Text $applicability;
    private ?Text $limits;
    private ?Text $justification;
    private PlanSuggestionStatus $status = PlanSuggestionStatus::Received;
    private ?Text $decisionReason = null;
    private ?Day $reviewOn = null;

    public function __construct(
        private PlanSuggestionId $id,
        private OrganisationId $organisationId,
        private SuggestionOrigin $origin,
        private Label $title,
        private Text $content,
        SuggestionBasis $basis,
        private AccountId $submittedBy,
        private \DateTimeImmutable $submittedAt,
    ) {
        $this->nature = $basis->nature;
        $this->finding = $basis->finding;
        $this->reference = $basis->reference;
        $this->publishedOn = $basis->publishedOn;
        $this->sourceChangeId = $basis->sourceChangeId;
        $this->lessonId = $basis->lessonId;
        $this->applicability = $basis->applicability;
        $this->limits = $basis->limits;
        $this->justification = $basis->justification;
    }

    /**
     * @throws InvalidPlanException
     */
    public function consult(): void
    {
        if (PlanSuggestionStatus::Received !== $this->status) {
            throw InvalidPlanException::transition($this->status->value, PlanSuggestionStatus::Consulted->value);
        }
        $this->status = PlanSuggestionStatus::Consulted;
    }

    /**
     * @throws InvalidPlanException
     */
    public function accept(?Text $reason): void
    {
        $this->decide(PlanSuggestionStatus::Accepted, $reason);
    }

    /**
     * @throws InvalidPlanException when it is no longer to be decided, or the day is in the past
     */
    public function postpone(Text $reason, Day $reviewOn, \DateTimeImmutable $now): void
    {
        if ($reviewOn->isBefore(Day::of($now))) {
            throw InvalidPlanException::reviewDateRequired();
        }
        $this->decide(PlanSuggestionStatus::Postponed, $reason);
        $this->reviewOn = $reviewOn;
    }

    /**
     * @throws InvalidPlanException
     */
    public function refuse(Text $reason): void
    {
        $this->decide(PlanSuggestionStatus::Refused, $reason);
    }

    /**
     * @throws InvalidPlanException
     */
    public function withdraw(Text $reason): void
    {
        $this->decide(PlanSuggestionStatus::Withdrawn, $reason);
    }

    public function id(): PlanSuggestionId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function origin(): SuggestionOrigin
    {
        return $this->origin;
    }

    public function title(): Label
    {
        return $this->title;
    }

    public function content(): Text
    {
        return $this->content;
    }

    public function nature(): SuggestionNature
    {
        return $this->nature;
    }

    public function finding(): SuggestionFinding
    {
        return $this->finding;
    }

    public function reference(): ?Label
    {
        return $this->reference;
    }

    public function publishedOn(): ?Day
    {
        return $this->publishedOn;
    }

    public function sourceChangeId(): ?SourceChangeId
    {
        return $this->sourceChangeId;
    }

    public function lessonId(): ?LessonId
    {
        return $this->lessonId;
    }

    public function applicability(): ?Text
    {
        return $this->applicability;
    }

    public function limits(): ?Text
    {
        return $this->limits;
    }

    public function justification(): ?Text
    {
        return $this->justification;
    }

    public function submittedBy(): AccountId
    {
        return $this->submittedBy;
    }

    public function submittedAt(): \DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function status(): PlanSuggestionStatus
    {
        return $this->status;
    }

    public function decisionReason(): ?Text
    {
        return $this->decisionReason;
    }

    public function reviewOn(): ?Day
    {
        return $this->reviewOn;
    }

    /**
     * @throws InvalidPlanException
     */
    private function decide(PlanSuggestionStatus $status, ?Text $reason): void
    {
        if (!$this->status->isDecidable()) {
            throw InvalidPlanException::transition($this->status->value, $status->value);
        }
        $this->status = $status;
        $this->decisionReason = $reason;
        $this->reviewOn = null;
    }
}
