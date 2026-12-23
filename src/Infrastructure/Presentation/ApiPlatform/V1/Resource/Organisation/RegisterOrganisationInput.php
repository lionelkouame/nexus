<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use Symfony\Component\Validator\Constraints as Assert;

final class RegisterOrganisationInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $name = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    public string $legalIdentifier = '';

    /** For a demonstration or a training: never counted in the reports. */
    public bool $fictitious = false;
}
