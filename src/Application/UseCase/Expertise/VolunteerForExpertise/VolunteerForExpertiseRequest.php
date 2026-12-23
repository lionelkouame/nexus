<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\VolunteerForExpertise;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class VolunteerForExpertiseRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $missionId,
        public bool $noConflict,
        public ?string $conflict = null,
    ) {}
}
