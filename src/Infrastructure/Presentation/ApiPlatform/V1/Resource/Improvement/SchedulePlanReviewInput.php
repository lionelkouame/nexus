<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use Symfony\Component\Validator\Constraints as Assert;

final class SchedulePlanReviewInput
{
    #[Assert\Choice(choices: ['document', 'exercise', 'exercise_review'])]
    public string $kind = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $title = '';

    #[Assert\NotBlank]
    #[Assert\Date]
    public string $nextReviewOn = '';

    #[Assert\Date]
    public ?string $lastReviewedOn = null;
}
