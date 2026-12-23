<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation;

use Symfony\Component\Validator\Constraints as Assert;

final class ChangeOrganisationStatusInput
{
    #[Assert\Choice(choices: ['admit', 'suspend', 'reinstate', 'end'])]
    public string $decision = '';

    #[Assert\Length(max: 190)]
    public ?string $reference = null;

    #[Assert\Length(max: 1000)]
    public ?string $reason = null;
}
