<?php

declare(strict_types=1);

namespace App\Domain\ReadModel\ExceptionalAccess;

final readonly class ExceptionalAccessList
{
    /**
     * @param list<ExceptionalAccessDetails> $items most recent request first
     */
    public function __construct(
        public array $items,
    ) {}
}
