<?php

declare(strict_types=1);

namespace App\Application\UseCase\Improvement\AddActionProof;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class AddActionProofRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $actionId,
        public string $reference,
    ) {}
}
