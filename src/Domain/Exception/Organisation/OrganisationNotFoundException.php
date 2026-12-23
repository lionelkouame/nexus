<?php

declare(strict_types=1);

namespace App\Domain\Exception\Organisation;

use App\Domain\Exception\NotFoundException;

final class OrganisationNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Organisation "%s" not found.', $id));
    }
}
