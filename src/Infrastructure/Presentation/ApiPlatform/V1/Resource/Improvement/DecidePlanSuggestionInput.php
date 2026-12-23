<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * "responsible" is the id of an access in force to the space.
 */
final class DecidePlanSuggestionInput
{
    #[Assert\Choice(choices: ['consult', 'accept', 'postpone', 'refuse', 'withdraw'])]
    public string $decision = '';

    #[Assert\Length(max: 2000)]
    public ?string $reason = null;

    #[Assert\Date]
    public ?string $reviewOn = null;

    #[Assert\Length(max: 50)]
    public ?string $responsible = null;

    #[Assert\Date]
    public ?string $dueOn = null;

    #[Assert\Length(max: 200)]
    public ?string $expectedProof = null;

    #[Assert\Length(max: 200)]
    public ?string $relatedItem = null;
}
