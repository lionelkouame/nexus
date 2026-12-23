<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use Symfony\Component\Validator\Constraints as Assert;

final class ReexamineSuggestionInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    public string $changeId = '';

    #[Assert\Choice(choices: ['signal', 'replaced', 'repealed', 'no_longer_valid'])]
    public string $evolution = '';

    #[Assert\Choice(choices: ['keep', 'postpone', 'reopen', 'replace'])]
    public string $outcome = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 2000)]
    public string $reason = '';

    #[Assert\Date]
    public ?string $reviewOn = null;
}
