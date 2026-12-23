<?php

declare(strict_types=1);

namespace App\Domain\Exception\Watch;

use App\Domain\Exception\NotFoundException;

final class WatchedSourceNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Watched source "%s" not found.', $id));
    }
}
