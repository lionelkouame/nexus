<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Expertise\ExpertCommitmentId;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Shared\Text;

/**
 * What a volunteer declared before taking part in an expertise: no conflict of interest, or which
 * one. Written once, never changed: who volunteers again declares again, and the last one counts.
 */
final class ExpertCommitment
{
    public function __construct(
        private ExpertCommitmentId $id,
        private ExpertiseRequestId $requestId,
        private AccountId $accountId,
        private ?Text $conflict,
        private \DateTimeImmutable $declaredAt,
    ) {}

    public function id(): ExpertCommitmentId
    {
        return $this->id;
    }

    public function requestId(): ExpertiseRequestId
    {
        return $this->requestId;
    }

    public function accountId(): AccountId
    {
        return $this->accountId;
    }

    public function conflict(): ?Text
    {
        return $this->conflict;
    }

    public function declaredAt(): \DateTimeImmutable
    {
        return $this->declaredAt;
    }
}
