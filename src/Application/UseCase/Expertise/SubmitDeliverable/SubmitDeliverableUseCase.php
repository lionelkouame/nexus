<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\SubmitDeliverable;

use App\Application\Service\Expertise\ExpertiseAccess;
use App\Application\Service\Expertise\ExpertisePresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\ExpertiseDeliverable;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Expertise\ExpertiseRequestNotFoundException;
use App\Domain\Exception\Expertise\InvalidExpertiseException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Skill\SkillNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\ValueObject\Expertise\DeliverableStatus;
use App\Domain\ValueObject\Expertise\ExpertiseDeliverableId;
use App\Domain\ValueObject\Shared\Text;

/**
 * An expert assigned to the mission submits a version of the deliverable, with its sources and its
 * limits. After the delivery, it is a revision.
 *
 * @implements UseCaseInterface<SubmitDeliverableRequest, SubmitDeliverableResponse>
 */
final readonly class SubmitDeliverableUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private ExpertiseAccess $access,
        private ExpertiseRepositoryInterface $expertise,
        private ExpertisePresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param SubmitDeliverableRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws ExpertiseRequestNotFoundException
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidExpertiseException
     * @throws InvalidValueException
     * @throws SkillNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): SubmitDeliverableResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $expertise = $this->access->load($actor, $request->requestId);
        if (!$this->access->sides($actor, $expertise)->contributes) {
            throw ActionNotAllowedException::assignedExpertsOnly();
        }
        $expertise->requireRunning();
        $versions = $this->expertise->deliverablesOf($expertise->id());
        if (DeliverableStatus::ToReview === ($versions[0] ?? null)?->status()) {
            throw InvalidExpertiseException::versionPending();
        }
        $this->expertise->saveDeliverable(new ExpertiseDeliverable(
            ExpertiseDeliverableId::make($this->idGenerator->generate()),
            $expertise->id(),
            \count($versions) + 1,
            new Text($request->content),
            new Text($request->sources, 5000),
            new Text($request->limits, 5000),
            $actor->id(),
            $this->clock->now(),
        ));

        return new SubmitDeliverableResponse($this->presenter->details($actor, $expertise));
    }
}
