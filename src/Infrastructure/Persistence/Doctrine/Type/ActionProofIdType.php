<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Improvement\ActionProofId;

/**
 * @extends AbstractIdentifierType<ActionProofId>
 */
final class ActionProofIdType extends AbstractIdentifierType
{
    protected function create(string $value): ActionProofId
    {
        return ActionProofId::make($value);
    }
}
