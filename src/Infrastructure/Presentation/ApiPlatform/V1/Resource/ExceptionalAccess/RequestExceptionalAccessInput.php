<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\ExceptionalAccess;

use Symfony\Component\Validator\Constraints as Assert;

final class RequestExceptionalAccessInput
{
    #[Assert\NotBlank]
    public string $structureId = '';

    #[Assert\Choice(choices: ['member', 'coordinator'])]
    public string $role = 'member';

    #[Assert\NotBlank]
    #[Assert\Length(min: 20, max: 2000)]
    public string $justification = '';

    #[Assert\Range(min: 1, max: 24)]
    public int $hours = 1;
}
