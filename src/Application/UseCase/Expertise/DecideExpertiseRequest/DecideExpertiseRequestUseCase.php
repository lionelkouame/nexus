<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\DecideExpertiseRequest;

use App\Application\Service\Expertise\ExpertiseAccess;
use App\Application\Service\Expertise\ExpertiseNotice;
use App\Application\Service\Expertise\ExpertisePresenter;
use App\Application\Service\Project\ProjectAccess;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Account;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Entity\Mission;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Expertise\ExpertiseRequestNotFoundException;
use App\Domain\Exception\Expertise\InvalidExpertiseException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Mission\InvalidAssignmentException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Project\ProjectNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Skill\SkillNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Text;

/**
 * A coordinator accepts a request, which publishes a mission in a project of the structure, declines it
 * or says that no expert is available. No mission exists before that decision. A representative of the
 * organisation withdraws it at any time before the delivery.
 *
 * @implements UseCaseInterface<DecideExpertiseRequestRequest, DecideExpertiseRequestResponse>
 */
final readonly class DecideExpertiseRequestUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private ExpertiseAccess $access,
        private ProjectAccess $projectAccess,
        private ExpertiseRepositoryInterface $expertise,
        private MissionRepositoryInterface $missions,
        private ExpertisePresenter $presenter,
        private ExpertiseNotice $notice,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param DecideExpertiseRequestRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ExpertiseRequestNotFoundException
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidExpertiseException
     * @throws InvalidAssignmentException
     * @throws InvalidValueException
     * @throws ProjectNotFoundException
     * @throws SkillNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): DecideExpertiseRequestResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $expertise = $this->access->load($actor, $request->requestId);
        $now = $this->clock->now();
        if ('withdraw' === $request->decision) {
            if (!$this->access->sides($actor, $expertise)->represents) {
                throw ActionNotAllowedException::representativesOnly();
            }
            $expertise->withdraw();
            $this->expertise->save($expertise);

            return new DecideExpertiseRequestResponse($this->presenter->details($actor, $expertise));
        }
        $this->access->requireCoordination($actor, $expertise);
        $mission = null;
        switch ($request->decision) {
            case 'accept':
                $mission = $this->mission($actor, $expertise, $request, $now);
                $expertise->accept($mission->id(), self::text($request->existingWork) ?? throw InvalidExpertiseException::existingWorkRequired());
                break;
            case 'decline':
                $expertise->decline(self::text($request->answer) ?? throw InvalidExpertiseException::reasonRequired());
                break;
            case 'unavailable':
                $expertise->giveUp(self::text($request->answer) ?? throw InvalidExpertiseException::reasonRequired());
                break;
            default:
                throw new InvalidValueException('The decision must be accept, decline, unavailable or withdraw.');
        }
        $this->transaction->run(function () use ($expertise, $mission, $now): void {
            if (null !== $mission) {
                $this->missions->save($mission);
            }
            $this->expertise->save($expertise);
            $this->notice->moved($expertise, $now);
        });

        return new DecideExpertiseRequestResponse($this->presenter->details($actor, $expertise));
    }

    /**
     * The mission says what the request says, and never which organisation asks.
     *
     * @throws ActionNotAllowedException
     * @throws ProjectNotFoundException
     * @throws InvalidAssignmentException
     * @throws InvalidExpertiseException
     * @throws InvalidValueException
     */
    private function mission(Account $actor, ExpertiseRequest $expertise, DecideExpertiseRequestRequest $request, \DateTimeImmutable $now): Mission
    {
        $project = $this->projectAccess->load($actor, $request->projectId ?? '', HabilitationRole::Coordinator);
        if (!$project->structureId()->equals($expertise->structureId())) {
            throw ProjectNotFoundException::withId($request->projectId ?? '');
        }
        $dueOn = null === $request->dueOn || '' === $request->dueOn ? $expertise->wishedOn() : new Day($request->dueOn);
        if ($dueOn->isBefore(Day::of($now))) {
            throw InvalidAssignmentException::pastDueDate();
        }

        return new Mission(MissionId::make($this->idGenerator->generate()), $project->id(), $project->structureId(), $expertise->subject(), $expertise->scope(), $dueOn, $expertise->skill(), $actor->id(), $now);
    }

    /**
     * @throws InvalidValueException
     */
    private static function text(?string $value): ?Text
    {
        return null === $value || '' === trim($value) ? null : new Text($value, 2000);
    }
}
