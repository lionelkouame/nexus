<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\DecideOrganisationAccess;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Organisation\OrganisationJournal;
use App\Application\Service\Organisation\OrganisationPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Organisation\OrganisationAccessNotFoundException;
use App\Domain\Exception\Organisation\OrganisationAlreadyExistsException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Shared\Text;

/**
 * Moves an access to a space forward. The administrators of the structure grant or refuse it, but
 * never their own nor one they asked for; the person alone accepts it, with the commitments; the
 * representative, an administrator or the person withdraws it, at once. A representative does not
 * withdraw another one, whom the organisation designated. Anyone else does not see it (404).
 *
 * @implements UseCaseInterface<DecideOrganisationAccessRequest, DecideOrganisationAccessResponse>
 */
final readonly class DecideOrganisationAccessUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private OrganisationRepositoryInterface $organisations,
        private OrganisationJournal $journal,
        private OrganisationPresenter $presenter,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param DecideOrganisationAccessRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationAccessNotFoundException
     * @throws OrganisationNotFoundException
     * @throws InvalidOrganisationException
     * @throws OrganisationAlreadyExistsException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): DecideOrganisationAccessResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $access = $this->organisations->getAccess(OrganisationAccessId::make($request->accessId, $this->idValidator));
        } catch (InvalidValueException) {
            throw OrganisationAccessNotFoundException::withId($request->accessId);
        }
        $organisation = $this->organisations->get($access->organisationId());
        $own = $access->accountId()->equals($actor->id());
        $administers = $this->access->administers($actor, $organisation->structureId());
        $represents = $this->access->represents($actor, $organisation);
        if (!$own && !$administers && !$represents) {
            throw OrganisationAccessNotFoundException::withId($request->accessId);
        }
        $note = '' === trim($request->reason ?? '') ? null : new Text($request->reason ?? '', 1000);
        $now = $this->clock->now();
        switch ($request->decision) {
            case 'grant':
            case 'refuse':
                $this->accessControl->require($actor, $organisation->structureId(), HabilitationRole::Admin);
                if ($own || $access->requestedBy()->equals($actor->id())) {
                    throw ActionNotAllowedException::ownOrganisationAccess();
                }
                if ('grant' === $request->decision) {
                    $access->grant($now);
                    $kind = OrganisationEventKind::AccessGranted;
                } else {
                    $note ??= throw InvalidOrganisationException::reasonRequired();
                    $access->refuse();
                    $kind = OrganisationEventKind::AccessRefused;
                }
                break;
            case 'accept':
                if (!$own) {
                    throw ActionNotAllowedException::personConcernedOnly();
                }
                if (!$organisation->isAdmitted()) {
                    throw InvalidOrganisationException::notAdmitted();
                }
                $access->accept($now);
                $kind = OrganisationEventKind::AccessAccepted;
                break;
            case 'revoke':
                if (!$own && !$administers && $access->isRepresentative()) {
                    throw ActionNotAllowedException::missingRole(HabilitationRole::Admin->value);
                }
                if (!$own && null === $note) {
                    throw InvalidOrganisationException::reasonRequired();
                }
                $access->revoke();
                $kind = OrganisationEventKind::AccessRevoked;
                break;
            default:
                throw new InvalidValueException('The decision must be grant, refuse, accept or revoke.');
        }
        $this->journal->access($organisation, $access, $kind, $note, $actor->id(), $now);

        return new DecideOrganisationAccessResponse($this->presenter->access($actor, $access));
    }
}
