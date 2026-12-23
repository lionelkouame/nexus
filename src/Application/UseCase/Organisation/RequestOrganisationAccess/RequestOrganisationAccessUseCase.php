<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RequestOrganisationAccess;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Organisation\OrganisationJournal;
use App\Application\Service\Organisation\OrganisationPresenter;
use App\Application\Service\Organisation\PersonFinder;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Organisation\OrganisationAlreadyExistsException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Shared\Day;

/**
 * A representative asks for the access of one person to the space of their organisation, until a
 * stated day. The association grants it, then the person accepts the commitments.
 *
 * @implements UseCaseInterface<RequestOrganisationAccessRequest, RequestOrganisationAccessResponse>
 */
final readonly class RequestOrganisationAccessUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private PersonFinder $people,
        private OrganisationJournal $journal,
        private OrganisationPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RequestOrganisationAccessRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws InvalidOrganisationException
     * @throws OrganisationAlreadyExistsException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): RequestOrganisationAccessResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->space($actor, $request->organisationId);
        if (!$this->access->represents($actor, $organisation)) {
            throw ActionNotAllowedException::representativesOnly();
        }
        $now = $this->clock->now();
        $number = $organisation->takeNextAccessNumber();
        $person = $this->people->withoutAccess($request->email, $organisation, $actor, $now);
        $access = OrganisationAccess::request(OrganisationAccessId::make($this->idGenerator->generate()), $organisation->id(), $number, $person->id(), new Day($request->endsOn), $actor->id(), $now);
        $this->journal->access($organisation, $access, OrganisationEventKind::AccessRequested, null, $actor->id(), $now);

        return new RequestOrganisationAccessResponse($this->presenter->access($actor, $access));
    }
}
