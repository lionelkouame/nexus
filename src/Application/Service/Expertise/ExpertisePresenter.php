<?php

declare(strict_types=1);

namespace App\Application\Service\Expertise;

use App\Domain\Entity\Account;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Entity\MemberSkill;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Skill\SkillNotFoundException;
use App\Domain\Exception\Watch\SourceChangeNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\Port\Repository\SkillRepositoryInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ReadModel\Expertise\DeliverableDetails;
use App\Domain\ReadModel\Expertise\ExpertiseDetails;
use App\Domain\ReadModel\Expertise\ExpertiseSummary;
use App\Domain\ReadModel\Expertise\ExpertiseVolunteer;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Expertise\DeliverableStatus;
use App\Domain\ValueObject\Watch\ChangeStatus;

/**
 * Presents a request for expertise to one of its sides, with no more than that side may read.
 */
final readonly class ExpertisePresenter
{
    public function __construct(
        private ExpertiseAccess $access,
        private ExpertiseRepositoryInterface $expertise,
        private OrganisationRepositoryInterface $organisations,
        private WatchedSourceRepositoryInterface $sources,
        private MissionRepositoryInterface $missions,
        private AccountRepositoryInterface $accounts,
        private SkillRepositoryInterface $skills,
        private ClockInterface $clock,
    ) {}

    /**
     * @throws OrganisationNotFoundException
     */
    public function summary(ExpertiseRequest $request, bool $ownOrganisation): ExpertiseSummary
    {
        return new ExpertiseSummary(
            $request->id()->value(),
            $request->subject()->value(),
            $ownOrganisation || $request->isNameShared() ? $this->organisations->get($request->organisationId())->name()->value() : null,
            $request->status()->value,
            $request->wishedOn()->value(),
            $request->isLateAt($this->clock->now()),
            $request->submittedAt(),
        );
    }

    /**
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     * @throws SkillNotFoundException
     */
    public function details(Account $reader, ExpertiseRequest $request): ExpertiseDetails
    {
        $sides = $this->access->sides($reader, $request);
        $works = $sides->coordinates || $sides->contributes;
        $summary = $this->summary($request, $sides->represents);
        $deliverables = [];
        foreach ($this->expertise->deliverablesOf($request->id()) as $deliverable) {
            if ($works || DeliverableStatus::Validated === $deliverable->status()) {
                $deliverables[] = new DeliverableDetails(
                    $deliverable->id()->value(),
                    $deliverable->number(),
                    $deliverable->content()->value(),
                    $deliverable->sources()->value(),
                    $deliverable->limits()->value(),
                    $deliverable->status()->value,
                    $deliverable->submittedAt(),
                    $works ? $this->name($deliverable->authorId()) : null,
                    $works ? $deliverable->reviewNote()?->value() : null,
                );
            }
        }

        return new ExpertiseDetails(
            $summary->id,
            $sides->represents ? $request->organisationId()->value() : null,
            $summary->organisationName,
            $request->structureId()->value(),
            $summary->subject,
            $request->scope()->value(),
            $request->deliverable()->value,
            $request->skill()?->value(),
            $request->reference()?->value(),
            $this->hasReferenceEvolved($request),
            $summary->wishedOn,
            $summary->late,
            $summary->status,
            $request->answer()?->value(),
            $works ? $request->existingWork()?->value() : null,
            $works ? $request->missionId()?->value() : null,
            $summary->submittedAt,
            $sides->represents,
            $sides->coordinates && !$sides->represents,
            $sides->contributes,
            $deliverables,
            $sides->coordinates ? $this->volunteers($request) : [],
        );
    }

    private function hasReferenceEvolved(ExpertiseRequest $request): bool
    {
        $changeId = $request->sourceChangeId();
        if (null === $changeId) {
            return false;
        }
        try {
            return ChangeStatus::Active !== $this->sources->getChange($changeId)->status();
        } catch (SourceChangeNotFoundException) {
            return true;
        }
    }

    /**
     * @return list<ExpertiseVolunteer>
     *
     * @throws AccountNotFoundException
     * @throws SkillNotFoundException
     */
    private function volunteers(ExpertiseRequest $request): array
    {
        $missionId = $request->missionId();
        if (null === $missionId) {
            return [];
        }

        $skill = $request->skill();
        $holders = null === $skill ? null : array_map(
            static fn (MemberSkill $holding): string => $holding->accountId()->value(),
            $this->skills->verifiedHolders($this->skills->getSkillByCode($skill)->id()),
        );
        $volunteers = [];
        foreach ($this->expertise->commitmentsOf($request->id()) as $commitment) {
            $participation = $this->missions->findParticipation($missionId, $commitment->accountId());
            if (null === $participation || $participation->isWithdrawn()) {
                continue;
            }
            $volunteers[] = new ExpertiseVolunteer(
                $commitment->accountId()->value(),
                $this->name($commitment->accountId()),
                $commitment->conflict()?->value(),
                $participation->isAssigned(),
                null === $holders ? null : \in_array($commitment->accountId()->value(), $holders, true),
            );
        }

        return $volunteers;
    }

    /**
     * @throws AccountNotFoundException
     */
    private function name(AccountId $id): string
    {
        return $this->accounts->get($id)->displayName()->value();
    }
}
