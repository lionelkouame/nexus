<?php

declare(strict_types=1);

namespace App\Domain\Exception\Organisation;

use App\Domain\Exception\NotFoundException;

final class EligibilityCriterionNotFoundException extends NotFoundException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('Eligibility criterion "%s" not found.', $id));
    }
}
