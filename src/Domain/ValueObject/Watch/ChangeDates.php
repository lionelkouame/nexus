<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Watch;

use App\Domain\ValueObject\Shared\Day;

/**
 * The dates of a change, kept apart and never deduced from one another. Null: not known.
 */
final readonly class ChangeDates
{
    public function __construct(
        public ?Day $publishedOn = null,
        public ?Day $inForceOn = null,
        public ?Day $appliesOn = null,
        public ?Day $transposedBy = null,
    ) {}
}
