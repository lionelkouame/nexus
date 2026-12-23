<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch;

use Symfony\Component\Validator\Constraints as Assert;

final class DecideSourceInput
{
    #[Assert\Choice(choices: ['authorise', 'withdraw'])]
    public string $decision = '';

    #[Assert\Length(max: 1000)]
    public ?string $reason = null;
}
