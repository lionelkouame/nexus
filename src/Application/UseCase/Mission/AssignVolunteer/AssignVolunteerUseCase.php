<?php

declare(strict_types=1);

namespace App\Application\UseCase\Mission\AssignVolunteer;

use App\Application\Service\Expertise\ExpertiseMissions;
use App\Application\Service\Mission\MissionAccess;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Participation;
use App\Domain\Event\Mission\VolunteerAssigned;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Mission\AlreadyParticipatingException;
use App\Domain\Exception\Mission\InvalidAssignmentException;
use App\Domain\Exception\Mission\MissionNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Event\DomainEventPublisherInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\ReadModel\Mission\ParticipationDetails;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Mission\ParticipationId;

/**
 * A coordinator assigns a member of the structure to a mission, whether they applied or were suggested.
 *
 * @implements UseCaseInterface<AssignVolunteerRequest, AssignVolunteerResponse>
 */
final readonly class AssignVolunteerUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private MissionAccess $missionAccess,
        private AccountRepositoryInterface $accounts,
        private HabilitationRepositoryInterface $habilitations,
        private MissionRepositoryInterface $missions,
        private ExpertiseMissions $expertise,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
        private DomainEventPublisherInterface $events,
    ) {}

    /**
     * @param AssignVolunteerRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws MissionNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidAssignmentException
     * @throws AlreadyParticipatingException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): AssignVolunteerResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $mission = $this->missionAccess->load($actor, $request->missionId, HabilitationRole::Coordinator);
        try {
            $volunteer = $this->accounts->get(AccountId::make($request->accountId));
        } catch (InvalidValueException) {
            throw AccountNotFoundException::withId($request->accountId);
        }
        if (!$volunteer->isActive() || null === $this->habilitations->find($volunteer->id(), $mission->structureId())) {
            throw InvalidAssignmentException::notAMember();
        }
        $this->expertise->requireAssignable($mission, $volunteer->id());
        $now = $this->clock->now();

        $participation = $this->missions->findParticipation($mission->id(), $volunteer->id());
        if (null === $participation) {
            $participation = Participation::assignDirectly(ParticipationId::make($this->idGenerator->generate()), $mission->id(), $volunteer->id(), $actor->id(), $now);
        } elseif ($participation->isWithdrawn()) {
            throw InvalidAssignmentException::withdrawn();
        } else {
            $participation->assign($actor->id(), $now);
        }
        $this->missions->saveParticipation($participation);
        $this->events->publish(new VolunteerAssigned($mission->id()->value(), $volunteer->id()->value(), $mission->title()->value(), $now));

        return new AssignVolunteerResponse(ParticipationDetails::of($participation));
    }
}
