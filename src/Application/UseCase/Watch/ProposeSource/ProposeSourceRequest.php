<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\ProposeSource;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ProposeSourceRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        public string $structureId,
        public string $name,
        public string $publisher,
        public string $address,
        public string $territory,
        public string $frequency,
    ) {}
}
