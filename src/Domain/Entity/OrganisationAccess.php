<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationAccessStatus;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Organisation\OrganisationRole;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;

/**
 * The access of one person to the private space of an organisation (requirement GC-02): always
 * personal, limited in time, granted by the association and accepted by the person. A
 * representative is designated from a proof; the other accesses are asked for by a representative.
 */
final class OrganisationAccess
{
    public const int MAXIMUM_DAYS = 366;

    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private ?\DateTimeImmutable $acceptedAt = null;

    private function __construct(
        private OrganisationAccessId $id,
        private OrganisationId $organisationId,
        private int $number,
        private AccountId $accountId,
        private OrganisationRole $role,
        private ?Label $designationReference,
        private Day $endsOn,
        private OrganisationAccessStatus $status,
        private AccountId $requestedBy,
        private \DateTimeImmutable $requestedAt,
    ) {}

    /**
     * @throws InvalidOrganisationException when the end date is out of bounds
     */
    public static function designate(OrganisationAccessId $id, OrganisationId $organisationId, int $number, AccountId $accountId, Label $designationReference, Day $endsOn, AccountId $by, \DateTimeImmutable $now): self
    {
        self::checkPeriod($endsOn, $now);

        return new self($id, $organisationId, $number, $accountId, OrganisationRole::Representative, $designationReference, $endsOn, OrganisationAccessStatus::Granted, $by, $now);
    }

    /**
     * @throws InvalidOrganisationException when the end date is out of bounds
     */
    public static function request(OrganisationAccessId $id, OrganisationId $organisationId, int $number, AccountId $accountId, Day $endsOn, AccountId $by, \DateTimeImmutable $now): self
    {
        self::checkPeriod($endsOn, $now);

        return new self($id, $organisationId, $number, $accountId, OrganisationRole::User, null, $endsOn, OrganisationAccessStatus::Requested, $by, $now);
    }

    /**
     * @throws InvalidOrganisationException
     */
    public function grant(\DateTimeImmutable $now): void
    {
        $this->requireNotExpired($now);
        $this->move([OrganisationAccessStatus::Requested], OrganisationAccessStatus::Granted);
    }

    /**
     * @throws InvalidOrganisationException
     */
    public function refuse(): void
    {
        $this->move([OrganisationAccessStatus::Requested], OrganisationAccessStatus::Refused);
    }

    /**
     * The person accepts the commitments of the space: the access opens.
     *
     * @throws InvalidOrganisationException
     */
    public function accept(\DateTimeImmutable $now): void
    {
        $this->requireNotExpired($now);
        $this->move([OrganisationAccessStatus::Granted], OrganisationAccessStatus::Active);
        $this->acceptedAt = $now;
    }

    /**
     * @throws InvalidOrganisationException
     */
    public function revoke(): void
    {
        $this->move([OrganisationAccessStatus::Requested, OrganisationAccessStatus::Granted, OrganisationAccessStatus::Active], OrganisationAccessStatus::Revoked);
    }

    public function isInForceAt(\DateTimeImmutable $now): bool
    {
        return OrganisationAccessStatus::Active === $this->status && !$this->isExpiredAt($now);
    }

    /**
     * Not refused, not revoked and not past its end date, whatever step it has reached.
     */
    public function isOpenAt(\DateTimeImmutable $now): bool
    {
        return !$this->status->isFinal() && !$this->isExpiredAt($now);
    }

    /**
     * The status shown: an access left open past its end date is expired.
     */
    public function statusAt(\DateTimeImmutable $now): string
    {
        return !$this->status->isFinal() && $this->isExpiredAt($now) ? 'expired' : $this->status->value;
    }

    public function isRepresentative(): bool
    {
        return OrganisationRole::Representative === $this->role;
    }

    public function id(): OrganisationAccessId
    {
        return $this->id;
    }

    public function organisationId(): OrganisationId
    {
        return $this->organisationId;
    }

    public function number(): int
    {
        return $this->number;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function role(): OrganisationRole
    {
        return $this->role;
    }

    public function designationReference(): ?Label
    {
        return $this->designationReference;
    }

    public function endsOn(): Day
    {
        return $this->endsOn;
    }

    public function status(): OrganisationAccessStatus
    {
        return $this->status;
    }

    public function requestedBy(): AccountId
    {
        return $this->requestedBy;
    }

    public function requestedAt(): \DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function acceptedAt(): ?\DateTimeImmutable
    {
        return $this->acceptedAt;
    }

    private function isExpiredAt(\DateTimeImmutable $now): bool
    {
        return $this->endsOn->isBefore(Day::of($now));
    }

    /**
     * @throws InvalidOrganisationException
     */
    private function requireNotExpired(\DateTimeImmutable $now): void
    {
        if ($this->isExpiredAt($now)) {
            throw InvalidOrganisationException::accessExpired();
        }
    }

    /**
     * @throws InvalidOrganisationException
     */
    private static function checkPeriod(Day $endsOn, \DateTimeImmutable $now): void
    {
        $days = Day::of($now)->daysUntil($endsOn);
        if ($days < 0 || $days > self::MAXIMUM_DAYS) {
            throw InvalidOrganisationException::accessPeriod(self::MAXIMUM_DAYS);
        }
    }

    /**
     * @param list<OrganisationAccessStatus> $from
     *
     * @throws InvalidOrganisationException
     */
    private function move(array $from, OrganisationAccessStatus $to): void
    {
        if (!\in_array($this->status, $from, true)) {
            throw InvalidOrganisationException::accessTransition($this->status->value, $to->value);
        }
        $this->status = $to;
    }
}
