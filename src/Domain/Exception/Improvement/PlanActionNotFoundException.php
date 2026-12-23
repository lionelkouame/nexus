<?php

declare(strict_types=1);

namespace App\Domain\Exception\Improvement;

use App\Domain\Exception\NotFoundException;

final class PlanActionNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Action "%s" not found.', $id));
    }
}
