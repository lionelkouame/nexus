<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessUseId;

/**
 * One trace of the use of an exceptional access: when its beneficiary reached the structure's content through it.
 */
class ExceptionalAccessUse
{
    public function __construct(
        private ExceptionalAccessUseId $id,
        private ExceptionalAccessId $accessId,
        private \DateTimeImmutable $usedAt,
    ) {}

    public function id(): ExceptionalAccessUseId
    {
        return $this->id;
    }

    public function accessId(): ExceptionalAccessId
    {
        return $this->accessId;
    }

    public function usedAt(): \DateTimeImmutable
    {
        return $this->usedAt;
    }
}
