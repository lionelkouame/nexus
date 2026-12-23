<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\Organisation;

/**
 * An access the person holds or is offered, shown in their own space.
 */
final readonly class MyOrganisation
{
    /**
     * @param bool $open whether the space can be entered now
     */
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
}
