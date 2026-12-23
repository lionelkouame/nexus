<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Watch;

/**
 * proposed → authorised → withdrawn. A withdrawn source never comes back: it is proposed anew.
 */
enum SourceStatus: string
{
    case Proposed = 'proposed';
    case Authorised = 'authorised';
    case Withdrawn = 'withdrawn';
}
