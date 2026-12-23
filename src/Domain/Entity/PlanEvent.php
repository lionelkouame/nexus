<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\PlanEventId;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Text;

/**
 * One line of the history of a plan, about a suggestion or an action. Written once, never changed.
 */
final class PlanEvent
{
    public function __construct(
        private PlanEventId $id,
        private OrganisationId $organisationId,
        private string $subjectId,
        private PlanEventKind $kind,
        private ?Text $note,
        private AccountId $actorId,
        private \DateTimeImmutable $occurredAt,
        private ?Day $dueOn = null,
    ) {}

    public function id(): PlanEventId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function subjectId(): string
    {
        return $this->subjectId;
    }

    public function kind(): PlanEventKind
    {
        return $this->kind;
    }

    public function note(): ?Text
    {
        return $this->note;
    }

    public function actorId(): AccountId
    {
        return $this->actorId;
    }

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }

    /**
     * The new due date, when the event is a postponement.
     */
    public function dueOn(): ?Day
    {
        return $this->dueOn;
    }
}
