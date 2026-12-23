<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The source was consulted and has not changed (reachable), or could not be read.
 */
final class RecordSourceCheckInput
{
    #[Assert\NotNull]
    public ?bool $reachable = null;

    #[Assert\Length(max: 1000)]
    public ?string $note = null;
}
