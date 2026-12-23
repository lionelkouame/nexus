<?php

declare(strict_types=1);

namespace App\Application\Service\Expertise;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Security\AccessControl;
use App\Domain\Entity\Account;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Exception\Expertise\ExpertiseRequestNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;

/**
 * Who reaches a request for expertise: the representatives of its organisation, the coordinators of
 * the association it was sent to, and the experts assigned to its mission. For anyone else, it does
 * not exist (404).
 */
final readonly class ExpertiseAccess
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private OrganisationRepositoryInterface $organisations,
        private ExpertiseRepositoryInterface $expertise,
        private MissionRepositoryInterface $missions,
        private IdValidatorInterface $idValidator,
    ) {}

    /**
     * @throws ExpertiseRequestNotFoundException
     * @throws OrganisationNotFoundException
     */
    public function load(Account $actor, string $id): ExpertiseRequest
    {
        try {
            $request = $this->expertise->get(ExpertiseRequestId::make($id, $this->idValidator));
        } catch (InvalidValueException) {
            throw ExpertiseRequestNotFoundException::withId($id);
        }
        $sides = $this->sides($actor, $request);
        if (!$sides->represents && !$sides->coordinates && !$sides->contributes) {
            throw ExpertiseRequestNotFoundException::withId($id);
        }

        return $request;
    }

    /**
     * @throws OrganisationNotFoundException
     */
    public function sides(Account $actor, ExpertiseRequest $request): ExpertiseSides
    {
        $missionId = $request->missionId();

        return new ExpertiseSides(
            $this->access->represents($actor, $this->organisations->get($request->organisationId())),
            $this->accessControl->has($actor, $request->structureId(), HabilitationRole::Coordinator),
            null !== $missionId
                && $this->accessControl->has($actor, $request->structureId(), HabilitationRole::Member)
                && true === $this->missions->findParticipation($missionId, $actor->id())?->isAssigned(),
        );
    }

    /**
     * Someone of the coordination who does not represent the organisation.
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     */
    public function requireCoordination(Account $actor, ExpertiseRequest $request): void
    {
        $sides = $this->sides($actor, $request);
        if (!$sides->coordinates) {
            throw ActionNotAllowedException::missingRole(HabilitationRole::Coordinator->value);
        }
        if ($sides->represents) {
            throw ActionNotAllowedException::ownExpertiseRequest();
        }
    }
}
