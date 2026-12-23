<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use Symfony\Component\Validator\Constraints as Assert;

final class AddEligibilityCriterionInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $label = '';
}
