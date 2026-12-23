<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\ListMyOrganisations;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Organisation\MyOrganisation;

final readonly class ListMyOrganisationsResponse implements UseCaseResponseInterface
{
    /**
     * @param list<MyOrganisation> $readModel
     */
    public function __construct(
        public array $readModel,
    ) {}
}
