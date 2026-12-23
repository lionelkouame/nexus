<?php

declare(strict_types=1);

namespace App\Domain\Exception\Watch;

use App\Domain\Exception\NotFoundException;

final class SourceChangeNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Source change "%s" not found.', $id));
    }
}
