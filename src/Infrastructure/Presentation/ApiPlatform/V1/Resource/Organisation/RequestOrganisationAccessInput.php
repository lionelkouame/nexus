<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use Symfony\Component\Validator\Constraints as Assert;

final class RequestOrganisationAccessInput
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email = '';

    #[Assert\NotBlank]
    #[Assert\Date]
    public string $endsOn = '';
}
