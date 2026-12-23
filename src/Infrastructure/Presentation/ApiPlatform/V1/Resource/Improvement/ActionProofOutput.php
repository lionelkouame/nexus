<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use App\Domain\ReadModel\Improvement\ActionProofDetails;

final readonly class ActionProofOutput
{
    public function __construct(
        public string $reference,
        public string $addedByName,
        public string $addedAt,
        public bool $current,
    ) {}

    public static function fromReadModel(ActionProofDetails $proof): self
    {
        return new self(
            $proof->reference,
            $proof->addedByName,
            $proof->addedAt->format(\DATE_ATOM),
            $proof->current,
        );
    }
}
