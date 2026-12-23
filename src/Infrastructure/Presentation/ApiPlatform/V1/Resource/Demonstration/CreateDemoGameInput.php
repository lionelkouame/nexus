<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateDemoGameInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $name = '';

    #[Assert\NotBlank]
    #[Assert\Date]
    public string $referenceOn = '';
}
