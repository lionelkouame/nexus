<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Expertise\InvalidExpertiseException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Expertise\DeliverableStatus;
use App\Domain\ValueObject\Expertise\ExpertiseDeliverableId;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Shared\Text;

/**
 * A numbered version of the answer to a request for expertise, with its sources and its limits. The
 * organisation reads it only once someone else than its author validated it.
 */
final class ExpertiseDeliverable
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private DeliverableStatus $status = DeliverableStatus::ToReview;
    private ?Text $reviewNote = null;
    private ?AccountId $reviewedBy = null;
    private ?\DateTimeImmutable $reviewedAt = null;

    public function __construct(
        private ExpertiseDeliverableId $id,
        private ExpertiseRequestId $requestId,
        private int $number,
        private Text $content,
        private Text $sources,
        private Text $limits,
        private AccountId $authorId,
        private \DateTimeImmutable $submittedAt,
    ) {}

    /**
     * @throws InvalidExpertiseException
     * @throws ActionNotAllowedException
     */
    public function validate(AccountId $by, ?Text $note, \DateTimeImmutable $now): void
    {
        $this->review(DeliverableStatus::Validated, $by, $note, $now);
    }

    /**
     * @throws InvalidExpertiseException
     * @throws ActionNotAllowedException
     */
    public function requestChanges(AccountId $by, Text $note, \DateTimeImmutable $now): void
    {
        $this->review(DeliverableStatus::ChangesRequested, $by, $note, $now);
    }

    public function id(): ExpertiseDeliverableId
    {
        return $this->id;
    }

    public function requestId(): ExpertiseRequestId
    {
        return $this->requestId;
    }

    public function number(): int
    {
        return $this->number;
    }

    public function content(): Text
    {
        return $this->content;
    }

    public function sources(): Text
    {
        return $this->sources;
    }

    public function limits(): Text
    {
        return $this->limits;
    }

    public function authorId(): AccountId
    {
        return $this->authorId;
    }

    public function submittedAt(): \DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function status(): DeliverableStatus
    {
        return $this->status;
    }

    public function reviewNote(): ?Text
    {
        return $this->reviewNote;
    }

    public function reviewedBy(): ?AccountId
    {
        return $this->reviewedBy;
    }

    public function reviewedAt(): ?\DateTimeImmutable
    {
        return $this->reviewedAt;
    }

    /**
     * @throws InvalidExpertiseException
     * @throws ActionNotAllowedException
     */
    private function review(DeliverableStatus $status, AccountId $by, ?Text $note, \DateTimeImmutable $now): void
    {
        if ($by->equals($this->authorId)) {
            throw ActionNotAllowedException::ownDeliverable();
        }
        if (DeliverableStatus::ToReview !== $this->status) {
            throw InvalidExpertiseException::alreadyReviewed();
        }
        $this->status = $status;
        $this->reviewNote = $note;
        $this->reviewedBy = $by;
        $this->reviewedAt = $now;
    }
}
