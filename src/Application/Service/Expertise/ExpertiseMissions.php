<?php

declare(strict_types=1);

namespace App\Application\Service\Expertise;

use App\Domain\Entity\ExpertCommitment;
use App\Domain\Entity\Mission;
use App\Domain\Exception\Mission\InvalidAssignmentException;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Expertise\ExpertiseStatus;

/**
 * What a mission that answers a request for expertise changes to the ordinary rules of Connect:
 * people take part voluntarily, after a declaration of interests, while the request is in progress.
 */
final readonly class ExpertiseMissions
{
    public function __construct(
        private ExpertiseRepositoryInterface $expertise,
    ) {}

    public function isExpertise(Mission $mission): bool
    {
        return null !== $this->expertise->findByMission($mission->id());
    }

    /**
     * Withdrawn, delivered or given up: nobody is asked for anything any more.
     */
    public function isOver(Mission $mission): bool
    {
        $request = $this->expertise->findByMission($mission->id());

        return null !== $request && ExpertiseStatus::InProgress !== $request->status();
    }

    /**
     * @throws InvalidAssignmentException
     */
    public function requireOrdinary(Mission $mission): void
    {
        if ($this->isExpertise($mission)) {
            throw InvalidAssignmentException::declarationRequired();
        }
    }

    /**
     * @throws InvalidAssignmentException
     */
    public function requireAssignable(Mission $mission, AccountId $accountId): void
    {
        $request = $this->expertise->findByMission($mission->id());
        if (null === $request) {
            return;
        }
        if (ExpertiseStatus::InProgress !== $request->status()) {
            throw InvalidAssignmentException::missionOver();
        }
        if (!array_any($this->expertise->commitmentsOf($request->id()), static fn (ExpertCommitment $commitment): bool => $commitment->accountId()->equals($accountId) && null === $commitment->conflict())) {
            throw InvalidAssignmentException::notAVolunteer();
        }
    }
}
