<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise;

use Symfony\Component\Validator\Constraints as Assert;

final class VolunteerForExpertiseInput
{
    public bool $noConflict = false;

    #[Assert\Length(max: 2000)]
    public ?string $conflict = null;
}
