<?php

declare(strict_types=1);

namespace App\Application\Service\Organisation;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Domain\Entity\Account;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Mandate\Power;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * Two separate doors (requirement GC-02). The record of an organisation is read by the
 * administrators of its structure and by the authority that decides its eligibility. Its private
 * space is read only by the people who hold an access in force, while it is admitted: no role in
 * the network opens it, whether volunteer, administrator or International. Behind a closed door,
 * the organisation does not exist (404).
 */
final readonly class OrganisationAccessControl
{
    public function __construct(
        private AccessControl $accessControl,
        private CompetentAuthority $authority,
        private OrganisationRepositoryInterface $organisations,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @throws OrganisationNotFoundException when the actor may not read the record
     */
    public function record(Account $actor, string $id): Organisation
    {
        $organisation = $this->find($id);
        if (!$this->readsRecords($actor, $organisation->structureId())) {
            throw OrganisationNotFoundException::withId($id);
        }

        return $organisation;
    }

    /**
     * The record, for an administrator of the structure.
     *
     * @throws OrganisationNotFoundException
     * @throws ActionNotAllowedException
     */
    public function administered(Account $actor, string $id): Organisation
    {
        $organisation = $this->record($actor, $id);
        $this->accessControl->require($actor, $organisation->structureId(), HabilitationRole::Admin);

        return $organisation;
    }

    /**
     * The one-way slot of the space (ADR 0026): the administrators of the structure may leave a
     * suggestion there, and read nothing back.
     *
     * @throws OrganisationNotFoundException
     * @throws ActionNotAllowedException
     * @throws InvalidOrganisationException when the organisation is not admitted
     */
    public function slot(Account $actor, string $id): Organisation
    {
        $organisation = $this->administered($actor, $id);
        if (!$organisation->isAdmitted()) {
            throw InvalidOrganisationException::notAdmitted();
        }

        return $organisation;
    }

    public function readsRecords(Account $actor, StructureId $structureId): bool
    {
        return $this->administers($actor, $structureId) || $this->decides($actor, $structureId);
    }

    public function administers(Account $actor, StructureId $structureId): bool
    {
        return $this->accessControl->has($actor, $structureId, HabilitationRole::Admin);
    }

    public function decides(Account $actor, StructureId $structureId): bool
    {
        return $actor->hasSecondFactor() && $this->authority->holds($actor, $structureId, Power::DecideEligibility);
    }

    /**
     * The organisation whose space the actor may enter.
     *
     * @throws OrganisationNotFoundException when they may not
     */
    public function space(Account $actor, string $id): Organisation
    {
        $organisation = $this->find($id);
        if (null === $this->accessInForce($actor, $organisation)) {
            throw OrganisationNotFoundException::withId($id);
        }

        return $organisation;
    }

    /**
     * The access that opens the space of the organisation to the actor now, if they hold one.
     */
    public function accessInForce(Account $actor, Organisation $organisation): ?OrganisationAccess
    {
        if (!$organisation->isAdmitted()) {
            return null;
        }
        $now = $this->clock->now();

        return array_find($this->organisations->accessesOfAccount($actor->id(), $organisation->id()), static fn (OrganisationAccess $access): bool => $access->isInForceAt($now));
    }

    public function represents(Account $actor, Organisation $organisation): bool
    {
        return true === $this->accessInForce($actor, $organisation)?->isRepresentative();
    }

    /**
     * @throws OrganisationNotFoundException
     */
    private function find(string $id): Organisation
    {
        try {
            return $this->organisations->get(OrganisationId::make($id, $this->idValidator));
        } catch (InvalidValueException) {
            throw OrganisationNotFoundException::withId($id);
        }
    }
}
