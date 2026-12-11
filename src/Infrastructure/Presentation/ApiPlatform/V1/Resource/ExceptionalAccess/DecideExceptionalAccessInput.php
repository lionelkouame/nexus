<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\ExceptionalAccess;

use Symfony\Component\Validator\Constraints as Assert;

final class DecideExceptionalAccessInput
{
    #[Assert\NotNull]
    public ?bool $approve = null;
}
