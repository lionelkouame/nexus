<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\ActionCompletion;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanActionStatus;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;

/**
 * An action that an organisation accepted (LOT 04, § 1): someone in charge, a proof expected, a due
 * date if there is one. Declared done, verified on a proof and closed are three different things.
 * Reopening it starts a new round: the former proofs are kept, and a new one is needed.
 */
final class PlanAction
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private PlanActionStatus $status = PlanActionStatus::ToDo;
    private ActionCompletion $completion = ActionCompletion::None;
    private int $round = 1;
    private ?AccountId $declaredBy = null;
    private ?Day $initialDueOn;

    /**
     * @throws InvalidPlanException when the due date is in the past
     */
    public function __construct(
        private PlanActionId $id,
        private OrganisationId $organisationId,
        private PlanSuggestionId $suggestionId,
        private Label $title,
        private AccountId $responsibleId,
        private ?Day $dueOn,
        private Label $expectedProof,
        private ?Label $relatedItem,
        private AccountId $acceptedBy,
        private \DateTimeImmutable $acceptedAt,
    ) {
        self::checkDueDate($dueOn, $acceptedAt);
        $this->initialDueOn = $dueOn;
    }

    /**
     * @throws InvalidPlanException
     */
    public function start(): void
    {
        $this->move([PlanActionStatus::ToDo, PlanActionStatus::Reopened], PlanActionStatus::InProgress);
    }

    /**
     * @throws InvalidPlanException
     */
    public function declareDone(AccountId $by): void
    {
        $this->move([PlanActionStatus::ToDo, PlanActionStatus::InProgress, PlanActionStatus::Reopened], PlanActionStatus::DeclaredDone);
        $this->completion = ActionCompletion::Declared;
        $this->declaredBy = $by;
    }

    /**
     * @param bool $proven whether a proof was added in the current round
     *
     * @throws InvalidPlanException
     * @throws ActionNotAllowedException when the person declared it done themselves
     */
    public function verify(AccountId $by, bool $proven): void
    {
        if (true === $this->declaredBy?->equals($by)) {
            throw ActionNotAllowedException::ownActionDeclaration();
        }
        if (PlanActionStatus::DeclaredDone === $this->status && !$proven) {
            throw InvalidPlanException::noProof();
        }
        $this->move([PlanActionStatus::DeclaredDone], PlanActionStatus::Verified);
        $this->completion = ActionCompletion::Verified;
    }

    /**
     * Closing keeps what was established. An action closed before being carried out stays not
     * carried out, with its reason.
     *
     * @throws InvalidPlanException
     */
    public function close(?Text $reason): void
    {
        if ($this->status->isPending() && null === $reason) {
            throw InvalidPlanException::reasonRequired();
        }
        if (PlanActionStatus::Closed === $this->status) {
            throw InvalidPlanException::alreadyClosed();
        }
        $this->status = PlanActionStatus::Closed;
    }

    /**
     * @throws InvalidPlanException
     */
    public function reopen(): void
    {
        $this->move([PlanActionStatus::DeclaredDone, PlanActionStatus::Verified, PlanActionStatus::Closed], PlanActionStatus::Reopened);
        $this->completion = ActionCompletion::None;
        $this->declaredBy = null;
        ++$this->round;
    }

    /**
     * An authorised postponement: the first due date is kept.
     *
     * @throws InvalidPlanException
     */
    public function reschedule(Day $dueOn, \DateTimeImmutable $now): void
    {
        if (!$this->status->isPending()) {
            throw InvalidPlanException::transition($this->status->value, 'rescheduled');
        }
        self::checkDueDate($dueOn, $now);
        $this->dueOn = $dueOn;
        $this->initialDueOn ??= $dueOn;
    }

    /**
     * @throws InvalidPlanException
     */
    public function reassign(AccountId $responsibleId): void
    {
        $this->requireNotClosed();
        $this->responsibleId = $responsibleId;
    }

    /**
     * @throws InvalidPlanException
     */
    public function requireNotClosed(): void
    {
        if (PlanActionStatus::Closed === $this->status) {
            throw InvalidPlanException::alreadyClosed();
        }
    }

    /**
     * Still to be carried out and past its due date. Being late has no other effect.
     */
    public function isLateAt(\DateTimeImmutable $now): bool
    {
        return $this->status->isPending() && true === $this->dueOn?->isBefore(Day::of($now));
    }

    public function id(): PlanActionId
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

    public function title(): Label
    {
        return $this->title;
    }

    public function responsibleId(): AccountId
    {
        return $this->responsibleId;
    }

    public function dueOn(): ?Day
    {
        return $this->dueOn;
    }

    public function initialDueOn(): ?Day
    {
        return $this->initialDueOn;
    }

    public function expectedProof(): Label
    {
        return $this->expectedProof;
    }

    public function relatedItem(): ?Label
    {
        return $this->relatedItem;
    }

    public function acceptedBy(): AccountId
    {
        return $this->acceptedBy;
    }

    public function acceptedAt(): \DateTimeImmutable
    {
        return $this->acceptedAt;
    }

    public function status(): PlanActionStatus
    {
        return $this->status;
    }

    public function completion(): ActionCompletion
    {
        return $this->completion;
    }

    public function round(): int
    {
        return $this->round;
    }

    /**
     * @throws InvalidPlanException
     */
    private static function checkDueDate(?Day $dueOn, \DateTimeImmutable $now): void
    {
        if (true === $dueOn?->isBefore(Day::of($now))) {
            throw InvalidPlanException::dueDateInThePast();
        }
    }

    /**
     * @param list<PlanActionStatus> $from
     *
     * @throws InvalidPlanException
     */
    private function move(array $from, PlanActionStatus $to): void
    {
        if (!\in_array($this->status, $from, true)) {
            throw InvalidPlanException::transition($this->status->value, $to->value);
        }
        $this->status = $to;
    }
}
