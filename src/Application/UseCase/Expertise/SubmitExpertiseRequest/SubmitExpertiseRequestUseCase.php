<?php

declare(strict_types=1);

namespace App\Application\UseCase\Expertise\SubmitExpertiseRequest;

use App\Application\Service\Expertise\ExpertisePresenter;
use App\Application\Service\Improvement\PlanReferences;
use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Expertise\InvalidExpertiseException;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Skill\SkillNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\SkillRepositoryInterface;
use App\Domain\ValueObject\Expertise\DeliverableKind;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Slug;
use App\Domain\ValueObject\Shared\Text;

/**
 * A representative asks the association for expertise. The request is voluntary, says the minimum and
 * opens nothing of the private space.
 *
 * @implements UseCaseInterface<SubmitExpertiseRequestRequest, SubmitExpertiseRequestResponse>
 */
final readonly class SubmitExpertiseRequestUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private PlanReferences $references,
        private SkillRepositoryInterface $skills,
        private ExpertiseRepositoryInterface $expertise,
        private ExpertisePresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param SubmitExpertiseRequestRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws InvalidExpertiseException
     * @throws InvalidPlanException
     * @throws InvalidValueException
     * @throws SkillNotFoundException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): SubmitExpertiseRequestResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->space($actor, $request->organisationId);
        if (!$this->access->represents($actor, $organisation)) {
            throw ActionNotAllowedException::representativesOnly();
        }
        $change = null === $request->referenceId || '' === $request->referenceId ? null : $this->references->get($organisation, $request->referenceId);
        $expertise = new ExpertiseRequest(
            ExpertiseRequestId::make($this->idGenerator->generate()),
            $organisation->id(),
            $organisation->structureId(),
            $request->shareName,
            new Label($request->subject),
            new Text($request->scope, 5000),
            DeliverableKind::tryFrom($request->deliverable) ?? throw new InvalidValueException('Unknown kind of deliverable.'),
            null === $request->skill || '' === $request->skill ? null : $this->skills->getSkillByCode(new Slug($request->skill))->code(),
            $change?->reference() ?? (null === $request->reference || '' === trim($request->reference) ? null : new Label($request->reference)),
            $change?->id(),
            new Day($request->wishedOn),
            $actor->id(),
            $this->clock->now(),
        );
        $this->expertise->save($expertise);

        return new SubmitExpertiseRequestResponse($this->presenter->details($actor, $expertise));
    }
}
