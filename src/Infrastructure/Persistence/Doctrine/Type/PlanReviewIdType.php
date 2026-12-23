<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Improvement\PlanReviewId;

/**
 * @extends AbstractIdentifierType<PlanReviewId>
 */
final class PlanReviewIdType extends AbstractIdentifierType
{
    protected function create(string $value): PlanReviewId
    {
        return PlanReviewId::make($value);
    }
}
