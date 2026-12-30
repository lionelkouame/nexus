<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\InvalidValueException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Decision\DecisionKind;
use App\Domain\ValueObject\Decision\DecisionRecordId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * One human decision about an account, a membership, a habilitation or a mandate: who
 * decided what, for whom, when, and what it replaced. The history only grows:
 * a record is never changed nor deleted, so a withdrawn right stays traceable.
 */
final class DecisionRecord
{
    private function __construct(
        private DecisionRecordId $id,
        private DecisionKind $kind,
        private AccountId $accountId,
        private ?StructureId $structureId,
        private ?Label $previousValue,
        private ?Label $newValue,
        private AccountId $decidedBy,
        private \DateTimeImmutable $decidedAt,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public static function accountReviewed(DecisionRecordId $id, AccountId $accountId, string $transition, AccountStatus $previous, AccountStatus $status, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        return new self($id, DecisionKind::ofAccountTransition($transition), $accountId, null, self::value($previous->value), self::value($status->value), $decidedBy, $now);
    }

    /**
     * Every open session of the account was closed, by the person themselves or a platform administrator.
     */
    public static function sessionsRevoked(DecisionRecordId $id, AccountId $accountId, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        return new self($id, DecisionKind::SessionsRevoked, $accountId, null, null, null, $decidedBy, $now);
    }

    /**
     * The person changed their password themselves, which closed their other sessions.
     */
    public static function passwordChanged(DecisionRecordId $id, AccountId $accountId, \DateTimeImmutable $now): self
    {
        return new self($id, DecisionKind::PasswordChanged, $accountId, null, null, null, $accountId, $now);
    }

    /**
     * A platform administrator removed the second factor of an account (lost device), at the request of its owner.
     */
    public static function secondFactorReset(DecisionRecordId $id, AccountId $accountId, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        return new self($id, DecisionKind::SecondFactorReset, $accountId, null, null, null, $decidedBy, $now);
    }

    /**
     * The person activated their second factor themselves, which closed their other sessions.
     */
    public static function secondFactorActivated(DecisionRecordId $id, AccountId $accountId, \DateTimeImmutable $now): self
    {
        return new self($id, DecisionKind::SecondFactorActivated, $accountId, null, null, null, $accountId, $now);
    }

    /**
     * The person deactivated their second factor themselves, which closed their other sessions.
     */
    public static function secondFactorDeactivated(DecisionRecordId $id, AccountId $accountId, \DateTimeImmutable $now): self
    {
        return new self($id, DecisionKind::SecondFactorDeactivated, $accountId, null, null, null, $accountId, $now);
    }

    public static function membershipDecided(DecisionRecordId $id, AccountId $accountId, StructureId $structureId, bool $accepted, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        return new self($id, $accepted ? DecisionKind::MembershipAccepted : DecisionKind::MembershipRejected, $accountId, $structureId, null, null, $decidedBy, $now);
    }

    /**
     * A first role in the structure, or a change of role when $previous is given.
     */
    public static function habilitationGranted(DecisionRecordId $id, AccountId $accountId, StructureId $structureId, ?HabilitationRole $previous, HabilitationRole $role, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        $kind = null === $previous ? DecisionKind::HabilitationGranted : DecisionKind::HabilitationChanged;

        return new self($id, $kind, $accountId, $structureId, null === $previous ? null : self::value($previous->value), self::value($role->value), $decidedBy, $now);
    }

    public static function habilitationRevoked(DecisionRecordId $id, AccountId $accountId, StructureId $structureId, HabilitationRole $role, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        return new self($id, DecisionKind::HabilitationRevoked, $accountId, $structureId, self::value($role->value), null, $decidedBy, $now);
    }

    /**
     * A change of category or status of a membership, with the value it replaces.
     */
    public static function membershipChanged(DecisionRecordId $id, DecisionKind $kind, Membership $membership, string $previous, string $new, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        return new self($id, $kind, $membership->accountId(), $membership->structureId(), self::value($previous), self::value($new), $decidedBy, $now);
    }

    /**
     * A step of an exceptional access (request, approval, rejection, early revocation), kept in the
     * history of its beneficiary and of the structure; the value tells the role and the duration.
     */
    public static function exceptionalAccess(DecisionRecordId $id, DecisionKind $kind, ExceptionalAccess $access, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        return new self($id, $kind, $access->beneficiaryId(), $access->structureId(), null, self::value(\sprintf('%s, %d h', $access->role()->value, $access->hours())), $decidedBy, $now);
    }

    /**
     * A function recorded for a person, or its end: the value tells the function.
     */
    public static function mandate(DecisionRecordId $id, DecisionKind $kind, Mandate $mandate, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        $function = self::value($mandate->function()->value);

        return new self($id, $kind, $mandate->accountId(), $mandate->structureId(), DecisionKind::MandateEnded === $kind ? $function : null, DecisionKind::MandateEnded === $kind ? null : $function, $decidedBy, $now);
    }

    /**
     * A power delegated to a person, or the revocation of that delegation: the value tells the power.
     */
    public static function delegation(DecisionRecordId $id, DecisionKind $kind, Delegation $delegation, AccountId $decidedBy, \DateTimeImmutable $now): self
    {
        $power = self::value($delegation->power()->value);

        return new self($id, $kind, $delegation->delegateId(), $delegation->structureId(), DecisionKind::DelegationRevoked === $kind ? $power : null, DecisionKind::DelegationRevoked === $kind ? null : $power, $decidedBy, $now);
    }

    public function id(): DecisionRecordId
    {
        return $this->id;
    }

    public function kind(): DecisionKind
    {
        return $this->kind;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function structureId(): ?StructureId
    {
        return $this->structureId;
    }

    public function previousValue(): ?Label
    {
        return $this->previousValue;
    }

    public function newValue(): ?Label
    {
        return $this->newValue;
    }

    public function decidedBy(): AccountId
    {
        return $this->decidedBy;
    }

    public function decidedAt(): \DateTimeImmutable
    {
        return $this->decidedAt;
    }

    /**
     * Statuses and roles are short enum values, always valid labels.
     */
    private static function value(string $value): Label
    {
        try {
            return new Label($value, 40);
        } catch (InvalidValueException $exception) {
            throw new \LogicException('An enum value is a valid label.', 0, $exception);
        }
    }
}
