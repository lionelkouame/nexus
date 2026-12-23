<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use Symfony\Component\Validator\Constraints as Assert;

final class ReviewDeliverableInput
{
    #[Assert\Choice(choices: ['validate', 'request_changes'])]
    public string $decision = '';

    #[Assert\Length(max: 2000)]
    public ?string $note = null;
}
