<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Watch;

/**
 * What the official source published. A proposal is not an applicable text and a repeal ends one:
 * neither can become a reference in use.
 */
enum ChangeNature: string
{
    case Publication = 'publication';
    case Proposal = 'proposal';
    case Modification = 'modification';
    case Rectification = 'rectification';
    case Repeal = 'repeal';

    public function mayBecomeAReference(): bool
    {
        return self::Proposal !== $this && self::Repeal !== $this;
    }
}
