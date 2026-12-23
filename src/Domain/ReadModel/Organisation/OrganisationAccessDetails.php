<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Organisation;

use App\Domain\Entity\OrganisationAccess;
use App\Domain\ValueObject\Account\AccountId;

final readonly class OrganisationAccessDetails
{
    /**
     * @param string $status requested, granted, active, refused, revoked or expired
     */
    public function __construct(
        public string $id,
        public int $number,
        public string $organisationId,
        public string $accountName,
        public string $role,
        public string $status,
        public string $endsOn,
        public ?string $designationReference,
        public ?\DateTimeImmutable $acceptedAt,
        public bool $own,
    ) {}

    public static function of(OrganisationAccess $access, string $accountName, AccountId $readerId, \DateTimeImmutable $now): self
    {
        return new self($access->id()->value(), $access->number(), $access->organisationId()->value(), $accountName, $access->role()->value, $access->statusAt($now), $access->endsOn()->value(), $access->designationReference()?->value(), $access->acceptedAt(), $access->accountId()->equals($readerId));
    }
}
