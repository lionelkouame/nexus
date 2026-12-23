<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use App\Domain\ReadModel\Organisation\OrganisationAccessDetails;

final readonly class OrganisationAccessOutput
{
    public function __construct(
        public string $id,
        public int $number,
        public string $organisationId,
        public string $accountName,
        public string $role,
        public string $status,
        public string $endsOn,
        public ?string $designationReference,
        public ?string $acceptedAt,
    ) {}

    public static function fromReadModel(OrganisationAccessDetails $access): self
    {
        return new self(
            $access->id,
            $access->number,
            $access->organisationId,
            $access->accountName,
            $access->role,
            $access->status,
            $access->endsOn,
            $access->designationReference,
            $access->acceptedAt?->format(\DATE_ATOM),
        );
    }
}
