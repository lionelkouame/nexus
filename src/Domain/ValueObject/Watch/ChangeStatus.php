<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Watch;

/**
 * to verify → validated (the content, by a person) → active (the use, by a separate decision) →
 * replaced by a later one, or withdrawn. Rejected, replaced and withdrawn are final: an obsolete
 * reference is never brought back.
 */
enum ChangeStatus: string
{
    case ToVerify = 'to_verify';
    case Validated = 'validated';
    case Active = 'active';
    case Replaced = 'replaced';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
}
