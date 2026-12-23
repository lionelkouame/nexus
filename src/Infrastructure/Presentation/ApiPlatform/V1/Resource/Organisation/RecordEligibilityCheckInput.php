<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use Symfony\Component\Validator\Constraints as Assert;

final class RecordEligibilityCheckInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    public string $criterionId = '';

    #[Assert\NotNull]
    public ?bool $met = null;

    #[Assert\NotBlank]
    #[Assert\Length(max: 190)]
    public string $reference = '';

    #[Assert\Date]
    public ?string $validUntil = null;
}
