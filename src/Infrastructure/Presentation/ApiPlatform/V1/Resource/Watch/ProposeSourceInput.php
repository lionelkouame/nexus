<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch;

use Symfony\Component\Validator\Constraints as Assert;

final class ProposeSourceInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $name = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $publisher = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 500)]
    public string $address = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $territory = '';

    #[Assert\Choice(choices: ['weekly', 'monthly', 'quarterly', 'yearly'])]
    public string $frequency = '';
}
