<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\ActionProofId;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Shared\Label;

/**
 * The reference of a proof added to an action, in the round it was added. Written once, and kept when
 * the action is reopened.
 */
final class ActionProof
{
    public function __construct(
        private ActionProofId $id,
        private PlanActionId $actionId,
        private int $round,
        private Label $reference,
        private AccountId $addedBy,
        private \DateTimeImmutable $addedAt,
    ) {}

    public function id(): ActionProofId
    {
        return $this->id;
    }

    public function actionId(): PlanActionId
    {
        return $this->actionId;
    }

    public function round(): int
    {
        return $this->round;
    }

    public function reference(): Label
    {
        return $this->reference;
    }

    public function addedBy(): AccountId
    {
        return $this->addedBy;
    }

    public function addedAt(): \DateTimeImmutable
    {
        return $this->addedAt;
    }
}
