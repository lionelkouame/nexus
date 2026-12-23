<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * "referenceId" is a reference in use in the association; "reference" names any other source.
 */
final class SubmitSuggestionInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $title = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 5000)]
    public string $content = '';

    #[Assert\Choice(choices: ['potential_obligation', 'confirmed_obligation', 'voluntary_orientation', 'insufficient_information'])]
    public string $nature = '';

    #[Assert\Choice(choices: ['documented', 'missing', 'to_verify', 'not_assessed', 'not_applicable'])]
    public string $finding = '';

    #[Assert\Length(max: 50)]
    public ?string $referenceId = null;

    #[Assert\Length(max: 200)]
    public ?string $reference = null;

    #[Assert\Length(max: 50)]
    public ?string $lessonId = null;

    #[Assert\Length(max: 2000)]
    public ?string $applicability = null;

    #[Assert\Length(max: 2000)]
    public ?string $limits = null;

    #[Assert\Length(max: 2000)]
    public ?string $justification = null;
}
