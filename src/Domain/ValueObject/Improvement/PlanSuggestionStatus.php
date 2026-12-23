<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * received → consulted → accepted, postponed, refused or withdrawn. A postponed one can still be
 * decided. Time and silence change nothing: only a person does.
 */
enum PlanSuggestionStatus: string
{
    case Received = 'received';
    case Consulted = 'consulted';
    case Accepted = 'accepted';
    case Postponed = 'postponed';
    case Refused = 'refused';
    case Withdrawn = 'withdrawn';

    public function isDecidable(): bool
    {
        return \in_array($this, [self::Received, self::Consulted, self::Postponed], true);
    }
}
