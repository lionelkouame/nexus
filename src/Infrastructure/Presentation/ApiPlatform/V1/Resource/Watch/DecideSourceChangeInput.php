<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch;

use Symfony\Component\Validator\Constraints as Assert;

final class DecideSourceChangeInput
{
    #[Assert\Choice(choices: ['validate', 'reject', 'activate', 'withdraw'])]
    public string $decision = '';

    #[Assert\Length(max: 1000)]
    public ?string $reason = null;
}
