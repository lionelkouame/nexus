<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use Symfony\Component\Validator\Constraints as Assert;

final class SubmitExpertiseRequestInput
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    public string $subject = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 5000)]
    public string $scope = '';

    #[Assert\Choice(choices: ['guide', 'template', 'recommendation', 'fictitious_exercise'])]
    public string $deliverable = '';

    #[Assert\NotBlank]
    #[Assert\Date]
    public string $wishedOn = '';

    #[Assert\Length(max: 60)]
    public ?string $skill = null;

    #[Assert\Length(max: 50)]
    public ?string $referenceId = null;

    #[Assert\Length(max: 200)]
    public ?string $reference = null;

    public bool $shareName = false;
}
