<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RecordEligibilityCheck;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Organisation\OrganisationRecord;

final readonly class RecordEligibilityCheckResponse implements UseCaseResponseInterface
{
    public function __construct(
        public OrganisationRecord $readModel,
    ) {}
}
