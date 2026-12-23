<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\OrganisationEventId;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Text;

/**
 * One line of the history of an organisation: written once, never changed nor erased.
 */
final class OrganisationEvent
{
    public function __construct(
        private OrganisationEventId $id,
        private OrganisationId $organisationId,
        private OrganisationEventKind $kind,
        private ?AccountId $subjectId,
        private ?Text $note,
        private AccountId $actorId,
        private \DateTimeImmutable $occurredAt,
    ) {}

    public function id(): OrganisationEventId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function kind(): OrganisationEventKind
    {
        return $this->kind;
    }

    public function subjectId(): ?AccountId
    {
        return $this->subjectId;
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
}
