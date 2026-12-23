<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use Symfony\Component\Validator\Constraints as Assert;

final class SubmitDeliverableInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 20000)]
    public string $content = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 5000)]
    public string $sources = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 5000)]
    public string $limits = '';
}
