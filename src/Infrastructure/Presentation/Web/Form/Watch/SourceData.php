<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Form\Watch;

use Symfony\Component\Validator\Constraints as Assert;

final class SourceData
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $name = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $publisher = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 500)]
    #[Assert\Url(protocols: ['https'], requireTld: true)]
    public string $address = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $territory = '';

    #[Assert\NotBlank]
    public string $frequency = 'monthly';
}
