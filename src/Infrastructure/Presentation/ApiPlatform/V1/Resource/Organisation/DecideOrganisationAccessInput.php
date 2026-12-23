<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use Symfony\Component\Validator\Constraints as Assert;

final class DecideOrganisationAccessInput
{
    #[Assert\Choice(choices: ['grant', 'refuse', 'accept', 'revoke'])]
    public string $decision = '';

    #[Assert\Length(max: 1000)]
    public ?string $reason = null;
}
