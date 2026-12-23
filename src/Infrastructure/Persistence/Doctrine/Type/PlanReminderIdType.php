<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Type;

use App\Domain\ValueObject\Improvement\PlanReminderId;

/**
 * @extends AbstractIdentifierType<PlanReminderId>
 */
final class PlanReminderIdType extends AbstractIdentifierType
{
    protected function create(string $value): PlanReminderId
    {
        return PlanReminderId::make($value);
    }
}
