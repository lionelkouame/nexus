<?php

declare(strict_types=1);

namespace App\Domain\Exception\ExceptionalAccess;

use App\Domain\Exception\NotFoundException;

final class ExceptionalAccessNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Exceptional access "%s" not found.', $id));
    }
}
