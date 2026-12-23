<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RegisterOrganisation;

use App\Application\Service\Organisation\OrganisationJournal;
use App\Application\Service\Organisation\OrganisationPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Organisation;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Organisation\OrganisationAlreadyExistsException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Structure\StructureType;

/**
 * An administrator of a national association records an organisation that applies. Recording it
 * admits nothing and opens nothing.
 *
 * @implements UseCaseInterface<RegisterOrganisationRequest, RegisterOrganisationResponse>
 */
final readonly class RegisterOrganisationUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private StructureRepositoryInterface $structures,
        private OrganisationJournal $journal,
        private OrganisationPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RegisterOrganisationRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws OrganisationAlreadyExistsException
     * @throws InvalidOrganisationException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): RegisterOrganisationResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $this->accessControl->require($actor, $structure->id(), HabilitationRole::Admin);
        if (StructureType::National !== $structure->type()) {
            throw InvalidOrganisationException::nationalStructureOnly();
        }
        $now = $this->clock->now();
        $organisation = new Organisation(OrganisationId::make($this->idGenerator->generate()), $structure->id(), new Label($request->name), new Label($request->legalIdentifier, 50), $actor->id(), $now, $request->fictitious);
        $this->journal->organisation($organisation, OrganisationEventKind::Registered, null, $actor->id(), $now);

        return new RegisterOrganisationResponse($this->presenter->record($actor, $organisation));
    }
}
