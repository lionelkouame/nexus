<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Expertise\ExpertCommitmentId;

/**
 * @extends AbstractIdentifierType<ExpertCommitmentId>
 */
final class ExpertCommitmentIdType extends AbstractIdentifierType
{
    protected function create(string $value): ExpertCommitmentId
    {
        return ExpertCommitmentId::make($value);
    }
}
