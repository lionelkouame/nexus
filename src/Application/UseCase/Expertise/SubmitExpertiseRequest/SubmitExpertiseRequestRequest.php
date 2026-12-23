<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\SubmitExpertiseRequest;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class SubmitExpertiseRequestRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $organisationId,
        public string $subject,
        public string $scope,
        public string $deliverable,
        public string $wishedOn,
        public ?string $skill = null,
        public ?string $referenceId = null,
        public ?string $reference = null,
        public bool $shareName = false,
    ) {}
}
