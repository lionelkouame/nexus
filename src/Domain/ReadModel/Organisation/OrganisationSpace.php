<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Organisation;

/**
 * The private space of an organisation, for the people who hold an access in force to it.
 */
final readonly class OrganisationSpace
{
    /**
     * @param list<string>                    $representatives their names
     * @param list<OrganisationAccessDetails> $accesses        for a representative; empty for the others
     * @param list<OrganisationEventDetails>  $history         of the accesses, for a representative; empty for the others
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
}
