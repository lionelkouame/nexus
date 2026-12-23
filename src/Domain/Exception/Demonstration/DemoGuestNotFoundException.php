<?php

declare(strict_types=1);

namespace App\Domain\Exception\Demonstration;

use App\Domain\Exception\NotFoundException;

final class DemoGuestNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Guest access "%s" not found.', $id));
    }
}
