<?php

declare(strict_types=1);

namespace App\Domain\Exception\Expertise;

use App\Domain\Exception\NotFoundException;

final class ExpertiseRequestNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Request for expertise "%s" not found.', $id));
    }
}
