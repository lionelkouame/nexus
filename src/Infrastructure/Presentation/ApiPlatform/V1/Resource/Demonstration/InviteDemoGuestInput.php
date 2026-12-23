<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration;

use Symfony\Component\Validator\Constraints as Assert;

final class InviteDemoGuestInput
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email = '';

    #[Assert\NotBlank]
    #[Assert\Date]
    public string $startsOn = '';

    #[Assert\NotBlank]
    #[Assert\Date]
    public string $endsOn = '';
}
