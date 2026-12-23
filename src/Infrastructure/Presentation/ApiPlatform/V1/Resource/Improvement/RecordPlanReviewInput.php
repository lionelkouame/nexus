<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use Symfony\Component\Validator\Constraints as Assert;

final class RecordPlanReviewInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 2000)]
    public string $outcome = '';

    #[Assert\Length(max: 2000)]
    public ?string $followUp = null;

    #[Assert\Date]
    public ?string $nextReviewOn = null;
}
