<?php

declare(strict_types=1);

namespace App\Application\Service\Report;

use App\Domain\ValueObject\Report\AnswerState;

/**
 * What one organisation lets a reader count. It stays inside the services that add it up.
 */
final readonly class SharedFigures
{
    /**
     * @param array<string, AnswerState> $answers by indicator
     * @param array<string, int>         $values  by measure, for the indicators shared only
     */
    public function __construct(
        public array $answers,
        public array $values,
    ) {}
}
