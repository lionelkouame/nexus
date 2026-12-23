<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\ChangeOrganisationStatus;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Organisation\OrganisationJournal;
use App\Application\Service\Organisation\OrganisationPresenter;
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
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;

/**
 * An administrator of the structure records the admission of an organisation, from its agreement,
 * or suspends, reinstates or ends it. Suspending closes its space at once; ending it also revokes
 * every access still open.
 *
 * @implements UseCaseInterface<ChangeOrganisationStatusRequest, ChangeOrganisationStatusResponse>
 */
final readonly class ChangeOrganisationStatusUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private OrganisationRepositoryInterface $organisations,
        private OrganisationJournal $journal,
        private OrganisationPresenter $presenter,
        private ClockInterface $clock,
    ) {}

    /**
     * @param ChangeOrganisationStatusRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws InvalidOrganisationException
     * @throws OrganisationAlreadyExistsException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): ChangeOrganisationStatusResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->administered($actor, $request->organisationId);
        $note = '' === trim($request->reason ?? '') ? null : new Text($request->reason ?? '', 1000);
        $now = $this->clock->now();
        switch ($request->decision) {
            case 'admit':
                if ('' === trim($request->reference ?? '')) {
                    throw InvalidOrganisationException::referenceRequired();
                }
                $agreement = new Label($request->reference ?? '', 190);
                $organisation->admit($agreement);
                $this->journal->organisation($organisation, OrganisationEventKind::Admitted, new Text($agreement->value()), $actor->id(), $now);
                break;
            case 'suspend':
                $organisation->suspend();
                $this->journal->organisation($organisation, OrganisationEventKind::Suspended, $note ?? throw InvalidOrganisationException::reasonRequired(), $actor->id(), $now);
                break;
            case 'reinstate':
                $organisation->reinstate();
                $this->journal->organisation($organisation, OrganisationEventKind::Reinstated, $note, $actor->id(), $now);
                break;
            case 'end':
                $organisation->end();
                /** @var list<OrganisationAccess> $revoked */
                $revoked = [];
                foreach ($this->organisations->accessesOf($organisation->id()) as $access) {
                    if (!$access->status()->isFinal()) {
                        $access->revoke();
                        $revoked[] = $access;
                    }
                }
                $this->journal->end($organisation, $revoked, $note ?? throw InvalidOrganisationException::reasonRequired(), $actor->id(), $now);
                break;
            default:
                throw new InvalidValueException('The decision must be admit, suspend, reinstate or end.');
        }

        return new ChangeOrganisationStatusResponse($this->presenter->record($actor, $organisation));
    }
}
