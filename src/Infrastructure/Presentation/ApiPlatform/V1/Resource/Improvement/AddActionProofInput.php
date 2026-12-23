<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use Symfony\Component\Validator\Constraints as Assert;

final class AddActionProofInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $reference = '';
}
