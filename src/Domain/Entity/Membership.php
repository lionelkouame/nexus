<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Membership\InvalidMembershipChangeException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Membership\MembershipCategory;
use App\Domain\ValueObject\Membership\MembershipId;
use App\Domain\ValueObject\Membership\MembershipStatus;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The membership of a person in a structure (LOT 01, step 3): distinct from the habilitation,
 * which says what the person may do there. Created by the acceptance of an application; only an
 * active membership gives the rights of a member, and suspending or ending it withdraws them
 * without erasing anything.
 */
class Membership
{
    private MembershipStatus $status = MembershipStatus::Active;

    private function __construct(
        private MembershipId $id,
        private AccountId $accountId,
        private StructureId $structureId,
        private MembershipCategory $category,
        private \DateTimeImmutable $effectiveFrom,
    ) {}

    /**
     * An accepted application: an active membership in the "volunteer" category.
     */
    public static function start(MembershipId $id, AccountId $accountId, StructureId $structureId, \DateTimeImmutable $now): self
    {
        return new self($id, $accountId, $structureId, MembershipCategory::Volunteer, $now);
    }

    /**
     * A new application accepted after an end: the membership is active again from now, in the
     * "volunteer" category.
     */
    public function restart(\DateTimeImmutable $now): void
    {
        $this->status = MembershipStatus::Active;
        $this->category = MembershipCategory::Volunteer;
        $this->effectiveFrom = $now;
    }

    /**
     * @throws InvalidMembershipChangeException
     */
    public function changeCategory(MembershipCategory $category): void
    {
        if (MembershipStatus::Ended === $this->status) {
            throw InvalidMembershipChangeException::ended();
        }
        $this->category = $category;
    }

    /**
     * active → suspended, suspended → active, active or suspended → ended.
     *
     * @throws InvalidMembershipChangeException
     */
    public function changeStatus(MembershipStatus $status): void
    {
        $allowed = match ($this->status) {
            MembershipStatus::Active => [MembershipStatus::Suspended, MembershipStatus::Ended],
            MembershipStatus::Suspended => [MembershipStatus::Active, MembershipStatus::Ended],
            MembershipStatus::Ended => [],
        };
        if (!\in_array($status, $allowed, true)) {
            throw InvalidMembershipChangeException::transition($this->status->value, $status->value);
        }
        $this->status = $status;
    }

    public function isActive(): bool
    {
        return MembershipStatus::Active === $this->status;
    }

    public function id(): MembershipId
    {
        return $this->id;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function structureId(): StructureId
    {
        return $this->structureId;
    }

    public function category(): MembershipCategory
    {
        return $this->category;
    }

    public function status(): MembershipStatus
    {
        return $this->status;
    }

    public function effectiveFrom(): \DateTimeImmutable
    {
        return $this->effectiveFrom;
    }
}
