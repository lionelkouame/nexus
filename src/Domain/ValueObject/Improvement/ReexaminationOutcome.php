<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * What a representative decided after a reference evolved: nothing changes, decide later, reopen the
 * action, or replace the suggestion and its action by a new suggestion.
 */
enum ReexaminationOutcome: string
{
    case Keep = 'keep';
    case Postpone = 'postpone';
    case Reopen = 'reopen';
    case Replace = 'replace';
}
