<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use App\Domain\ReadModel\Organisation\MyOrganisation;

final readonly class MyOrganisationOutput
{
    public function __construct(
        public string $accessId,
        public string $organisationId,
        public string $organisationName,
        public string $organisationStatus,
        public string $role,
        public string $status,
        public string $endsOn,
        public bool $open,
    ) {}

    public static function fromReadModel(MyOrganisation $organisation): self
    {
        return new self(
            $organisation->accessId,
            $organisation->organisationId,
            $organisation->organisationName,
            $organisation->organisationStatus,
            $organisation->role,
            $organisation->status,
            $organisation->endsOn,
            $organisation->open,
        );
    }
}
