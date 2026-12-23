<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use Symfony\Component\Validator\Constraints as Assert;

final class DecideEligibilityInput
{
    #[Assert\NotNull]
    public ?bool $eligible = null;

    #[Assert\Length(max: 1000)]
    public ?string $reason = null;
}
