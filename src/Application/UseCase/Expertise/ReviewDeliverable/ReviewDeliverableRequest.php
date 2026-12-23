<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\ReviewDeliverable;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ReviewDeliverableRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $deliverableId,
        public string $decision,
        public ?string $note = null,
    ) {}
}
