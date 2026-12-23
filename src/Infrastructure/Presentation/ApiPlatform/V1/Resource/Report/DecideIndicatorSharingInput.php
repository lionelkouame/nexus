<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report;

use Symfony\Component\Validator\Constraints as Assert;

final class DecideIndicatorSharingInput
{
    #[Assert\Choice(choices: ['observed_activity', 'requests', 'documented_actions', 'collective_needs'])]
    public string $indicator = '';

    #[Assert\Choice(choices: ['none', 'national', 'international'])]
    public string $level = '';
}
