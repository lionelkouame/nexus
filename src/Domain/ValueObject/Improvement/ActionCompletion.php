<?php

declare(strict_types=1);

namespace App\Domain\ValueObject\Improvement;

/**
 * What is established about the completion of an action, kept when it is closed: nothing, declared by
 * a person, or verified on a proof. None says that the action is effective.
 */
enum ActionCompletion: string
{
    case None = 'none';
    case Declared = 'declared';
    case Verified = 'verified';
}
