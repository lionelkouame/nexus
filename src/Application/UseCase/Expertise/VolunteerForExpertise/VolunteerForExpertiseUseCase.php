<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\VolunteerForExpertise;

use App\Application\Service\Mission\MissionAccess;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\ExpertCommitment;
use App\Domain\Entity\Participation;
use App\Domain\Exception\Expertise\InvalidExpertiseException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Mission\AlreadyParticipatingException;
use App\Domain\Exception\Mission\MissionNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\ReadModel\Mission\ParticipationDetails;
use App\Domain\ValueObject\Expertise\ExpertCommitmentId;
use App\Domain\ValueObject\Expertise\ExpertiseStatus;
use App\Domain\ValueObject\Mission\ParticipationId;
use App\Domain\ValueObject\Shared\Text;

/**
 * A member volunteers for a mission that answers a request for expertise, after saying whether they
 * have a conflict of interest. A coordinator then chooses.
 *
 * @implements UseCaseInterface<VolunteerForExpertiseRequest, VolunteerForExpertiseResponse>
 */
final readonly class VolunteerForExpertiseUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private MissionAccess $missionAccess,
        private MissionRepositoryInterface $missions,
        private ExpertiseRepositoryInterface $expertise,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param VolunteerForExpertiseRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws MissionNotFoundException
     * @throws AlreadyParticipatingException
     * @throws InvalidExpertiseException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): VolunteerForExpertiseResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $mission = $this->missionAccess->load($actor, $request->missionId);
        $expertise = $this->expertise->findByMission($mission->id()) ?? throw MissionNotFoundException::withId($request->missionId);
        if (ExpertiseStatus::InProgress !== $expertise->status()) {
            throw InvalidExpertiseException::notRunning();
        }
        $conflict = null === $request->conflict || '' === trim($request->conflict) ? null : new Text($request->conflict, 2000);
        if ($request->noConflict === (null !== $conflict)) {
            throw InvalidExpertiseException::declarationRequired();
        }
        $participation = $this->missions->findParticipation($mission->id(), $actor->id());
        if (null !== $participation && !$participation->isWithdrawn()) {
            throw AlreadyParticipatingException::create();
        }
        $now = $this->clock->now();
        if (null === $participation) {
            $participation = Participation::apply(ParticipationId::make($this->idGenerator->generate()), $mission->id(), $actor->id(), $now);
        } else {
            $participation->applyAgain();
        }
        $commitment = new ExpertCommitment(ExpertCommitmentId::make($this->idGenerator->generate()), $expertise->id(), $actor->id(), $conflict, $now);
        $this->transaction->run(function () use ($participation, $commitment): void {
            $this->missions->saveParticipation($participation);
            $this->expertise->addCommitment($commitment);
        });

        return new VolunteerForExpertiseResponse(ParticipationDetails::of($participation));
    }
}
