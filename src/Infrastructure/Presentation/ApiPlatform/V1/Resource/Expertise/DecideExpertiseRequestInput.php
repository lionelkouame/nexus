<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use Symfony\Component\Validator\Constraints as Assert;

final class DecideExpertiseRequestInput
{
    #[Assert\Choice(choices: ['accept', 'decline', 'unavailable', 'withdraw'])]
    public string $decision = '';

    #[Assert\Length(max: 2000)]
    public ?string $answer = null;

    #[Assert\Length(max: 50)]
    public ?string $projectId = null;

    #[Assert\Date]
    public ?string $dueOn = null;

    #[Assert\Length(max: 2000)]
    public ?string $existingWork = null;
}
