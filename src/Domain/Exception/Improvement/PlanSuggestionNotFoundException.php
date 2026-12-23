<?php

declare(strict_types=1);

namespace App\Domain\Exception\Improvement;

use App\Domain\Exception\NotFoundException;

final class PlanSuggestionNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Suggestion "%s" not found.', $id));
    }
}
