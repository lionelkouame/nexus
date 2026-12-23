<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Expertise\InvalidExpertiseException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Expertise\DeliverableKind;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Expertise\ExpertiseStatus;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Slug;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Watch\SourceChangeId;

/**
 * A voluntary request for expertise from an organisation to its association (LOT 04, § 5). It says
 * the minimum, gives no access to the private space, and shows the name of the organisation only if
 * the organisation chose to. The organisation alone decides what it does with the answer.
 */
final class ExpertiseRequest
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private ExpertiseStatus $status = ExpertiseStatus::Submitted;
    private ?MissionId $missionId = null;
    private ?Text $answer = null;
    private ?Text $existingWork = null;

    /**
     * @param Slug|null           $skill          a skill of the referential
     * @param Label|null          $reference      source and version, copied when it is asked
     * @param SourceChangeId|null $sourceChangeId when it is a reference in use in the association
     *
     * @throws InvalidExpertiseException
     */
    public function __construct(
        private ExpertiseRequestId $id,
        private OrganisationId $organisationId,
        private StructureId $structureId,
        private bool $nameShared,
        private Label $subject,
        private Text $scope,
        private DeliverableKind $deliverable,
        private ?Slug $skill,
        private ?Label $reference,
        private ?SourceChangeId $sourceChangeId,
        private Day $wishedOn,
        private AccountId $submittedBy,
        private \DateTimeImmutable $submittedAt,
    ) {
        if ($wishedOn->isBefore(Day::of($submittedAt))) {
            throw InvalidExpertiseException::dayInThePast();
        }
    }

    /**
     * @throws InvalidExpertiseException
     */
    public function accept(MissionId $missionId, Text $existingWork): void
    {
        $this->move([ExpertiseStatus::Submitted], ExpertiseStatus::InProgress);
        $this->missionId = $missionId;
        $this->existingWork = $existingWork;
    }

    /**
     * @throws InvalidExpertiseException
     */
    public function decline(Text $answer): void
    {
        $this->move([ExpertiseStatus::Submitted], ExpertiseStatus::Declined);
        $this->answer = $answer;
    }

    /**
     * No expert is available: the organisation is told, or pointed to a resource it may use.
     *
     * @throws InvalidExpertiseException
     */
    public function giveUp(Text $answer): void
    {
        $this->move([ExpertiseStatus::Submitted, ExpertiseStatus::InProgress], ExpertiseStatus::Unavailable);
        $this->answer = $answer;
    }

    /**
     * @throws InvalidExpertiseException
     */
    public function withdraw(): void
    {
        $this->move([ExpertiseStatus::Submitted, ExpertiseStatus::InProgress], ExpertiseStatus::Withdrawn);
    }

    /**
     * A version was validated; a later one may replace it.
     *
     * @throws InvalidExpertiseException
     */
    public function deliver(): void
    {
        $this->move([ExpertiseStatus::InProgress, ExpertiseStatus::Delivered], ExpertiseStatus::Delivered);
    }

    /**
     * Experts may work on it: before the first delivery, or on a new version afterwards.
     *
     * @throws InvalidExpertiseException
     */
    public function requireRunning(): void
    {
        if (ExpertiseStatus::InProgress !== $this->status && ExpertiseStatus::Delivered !== $this->status) {
            throw InvalidExpertiseException::notRunning();
        }
    }

    public function isLateAt(\DateTimeImmutable $now): bool
    {
        return $this->status->isOpen() && $this->wishedOn->isBefore(Day::of($now));
    }

    public function isNameShared(): bool
    {
        return $this->nameShared;
    }

    public function id(): ExpertiseRequestId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function structureId(): StructureId
    {
        return $this->structureId;
    }

    public function subject(): Label
    {
        return $this->subject;
    }

    public function scope(): Text
    {
        return $this->scope;
    }

    public function deliverable(): DeliverableKind
    {
        return $this->deliverable;
    }

    public function skill(): ?Slug
    {
        return $this->skill;
    }

    public function reference(): ?Label
    {
        return $this->reference;
    }

    public function sourceChangeId(): ?SourceChangeId
    {
        return $this->sourceChangeId;
    }

    public function wishedOn(): Day
    {
        return $this->wishedOn;
    }

    public function submittedBy(): AccountId
    {
        return $this->submittedBy;
    }

    public function submittedAt(): \DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function status(): ExpertiseStatus
    {
        return $this->status;
    }

    public function missionId(): ?MissionId
    {
        return $this->missionId;
    }

    public function answer(): ?Text
    {
        return $this->answer;
    }

    public function existingWork(): ?Text
    {
        return $this->existingWork;
    }

    /**
     * @param list<ExpertiseStatus> $from
     *
     * @throws InvalidExpertiseException
     */
    private function move(array $from, ExpertiseStatus $to): void
    {
        if (!\in_array($this->status, $from, true)) {
            throw InvalidExpertiseException::transition($this->status->value, $to->value);
        }
        $this->status = $to;
    }
}
