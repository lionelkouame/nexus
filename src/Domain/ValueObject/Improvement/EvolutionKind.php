<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * What happened to the reference behind a suggestion: a change reported and not in use, a new version
 * in use, a repeal whose content is validated, or a reference whose validity is no longer established.
 * Only the first one is uncertain.
 */
enum EvolutionKind: string
{
    case Signal = 'signal';
    case Replaced = 'replaced';
    case Repealed = 'repealed';
    case NoLongerValid = 'no_longer_valid';

    public function isConfirmed(): bool
    {
        return self::Signal !== $this;
    }
}
