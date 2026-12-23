<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\DesignateRepresentative;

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
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;

/**
 * An administrator of the structure records the representative an organisation designated, from the
 * proof of their designation. The person still has to accept the commitments of the space. An
 * administrator never designates themselves.
 *
 * @implements UseCaseInterface<DesignateRepresentativeRequest, DesignateRepresentativeResponse>
 */
final readonly class DesignateRepresentativeUseCase implements UseCaseInterface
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
     * @param DesignateRepresentativeRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws InvalidOrganisationException
     * @throws OrganisationAlreadyExistsException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): DesignateRepresentativeResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->administered($actor, $request->organisationId);
        $now = $this->clock->now();
        $number = $organisation->takeNextAccessNumber();
        $person = $this->people->withoutAccess($request->email, $organisation, $actor, $now);
        $reference = new Label($request->reference, 190);
        $access = OrganisationAccess::designate(OrganisationAccessId::make($this->idGenerator->generate()), $organisation->id(), $number, $person->id(), $reference, new Day($request->endsOn), $actor->id(), $now);
        $this->journal->access($organisation, $access, OrganisationEventKind::RepresentativeDesignated, new Text($reference->value()), $actor->id(), $now);

        return new DesignateRepresentativeResponse($this->presenter->access($actor, $access));
    }
}
