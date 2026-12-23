<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use App\Domain\ReadModel\Organisation\OrganisationSpace;

final readonly class OrganisationSpaceOutput
{
    /**
     * @param list<string> $representatives
     * @param list<OrganisationAccessOutput> $accesses
     * @param list<OrganisationEventOutput> $history
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $role,
        public string $endsOn,
        public bool $eligible,
        public array $representatives,
        public array $accesses,
        public array $history,
    ) {}

    public static function fromReadModel(OrganisationSpace $space): self
    {
        return new self(
            $space->id,
            $space->name,
            $space->role,
            $space->endsOn,
            $space->eligible,
            $space->representatives,
            array_map(OrganisationAccessOutput::fromReadModel(...), $space->accesses),
            array_map(OrganisationEventOutput::fromReadModel(...), $space->history),
        );
    }
}
