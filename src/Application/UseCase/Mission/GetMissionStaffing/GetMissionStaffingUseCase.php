<?php

declare(strict_types=1);

namespace App\Application\UseCase\Mission\GetMissionStaffing;

use App\Application\Service\Expertise\ExpertiseMissions;
use App\Application\Service\Mission\MissionAccess;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Mission\MissionNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Skill\SkillNotFoundException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\Port\Repository\SkillRepositoryInterface;
use App\Domain\ReadModel\Mission\MissionDetails;
use App\Domain\ReadModel\Mission\MissionStaffing;
use App\Domain\ReadModel\Mission\Volunteer;
use App\Domain\ValueObject\Habilitation\HabilitationRole;

/**
 * Participants of a mission and suggested volunteers: active members of the structure holding
 * the required skill, verified, who do not take part yet.
 *
 * @implements UseCaseInterface<GetMissionStaffingRequest, GetMissionStaffingResponse>
 */
final readonly class GetMissionStaffingUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private MissionAccess $missionAccess,
        private AccountRepositoryInterface $accounts,
        private HabilitationRepositoryInterface $habilitations,
        private MissionRepositoryInterface $missions,
        private SkillRepositoryInterface $skills,
        private ExpertiseMissions $expertise,
    ) {}

    /**
     * @param GetMissionStaffingRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws MissionNotFoundException
     * @throws AccountNotFoundException
     * @throws SkillNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): GetMissionStaffingResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $mission = $this->missionAccess->load($actor, $request->missionId, HabilitationRole::Coordinator);

        $participants = [];
        $taken = [];
        foreach ($this->missions->participationsOf($mission->id()) as $participation) {
            $taken[$participation->accountId()->value()] = true;
            $participants[] = new Volunteer($participation->accountId()->value(), $this->accounts->get($participation->accountId())->displayName()->value(), $participation->status()->value);
        }

        $suggestions = [];
        if (null !== $mission->requiredSkill()) {
            foreach ($this->skills->verifiedHolders($this->skills->getSkillByCode($mission->requiredSkill())->id()) as $holding) {
                $accountId = $holding->accountId();
                if (isset($taken[$accountId->value()]) || null === $this->habilitations->find($accountId, $mission->structureId())) {
                    continue;
                }
                $account = $this->accounts->get($accountId);
                if ($account->isActive()) {
                    $suggestions[] = new Volunteer($accountId->value(), $account->displayName()->value(), null);
                }
            }
        }

        return new GetMissionStaffingResponse(new MissionStaffing(MissionDetails::of($mission, null, $this->expertise->isExpertise($mission), $this->expertise->isOver($mission)), $participants, $suggestions));
    }
}
