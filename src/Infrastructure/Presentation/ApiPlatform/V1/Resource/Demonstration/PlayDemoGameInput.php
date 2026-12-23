<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration;

use Symfony\Component\Validator\Constraints as Assert;

final class PlayDemoGameInput
{
    /** A decision among "allowedMoves", or nothing to move time forward. */
    #[Assert\Length(max: 30)]
    public ?string $move = null;

    #[Assert\Range(min: 1, max: 60)]
    public ?int $days = null;
}
