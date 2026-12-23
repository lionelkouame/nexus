<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\DecideEligibility;

use App\Application\Service\Organisation\EligibilityConditions;
use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Organisation\OrganisationJournal;
use App\Application\Service\Organisation\OrganisationPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Organisation\OrganisationAlreadyExistsException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\ValueObject\Mandate\Power;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Shared\Text;

/**
 * The competent authority declares an organisation eligible to ADESS Global Crisis, once every
 * condition is met, or not eligible, with the reason. The decision does not open Global Crisis,
 * which stays closed for real access.
 *
 * @implements UseCaseInterface<DecideEligibilityRequest, DecideEligibilityResponse>
 */
final readonly class DecideEligibilityUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private CompetentAuthority $authority,
        private OrganisationAccessControl $access,
        private EligibilityConditions $conditions,
        private OrganisationJournal $journal,
        private OrganisationPresenter $presenter,
        private ClockInterface $clock,
    ) {}

    /**
     * @param DecideEligibilityRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws InvalidOrganisationException
     * @throws OrganisationAlreadyExistsException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): DecideEligibilityResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->record($actor, $request->organisationId);
        $title = $this->authority->require($actor, $organisation->structureId(), Power::DecideEligibility);
        $reason = trim($request->reason ?? '');
        if ($request->eligible) {
            $organisation->declareEligible($this->conditions->missing($organisation));
        } elseif ('' === $reason) {
            throw InvalidOrganisationException::reasonRequired();
        } else {
            $organisation->declareNotEligible();
        }
        $this->journal->organisation($organisation, $request->eligible ? OrganisationEventKind::Eligible : OrganisationEventKind::NotEligible, new Text('' === $reason ? $title : $reason.' ('.$title.')', 1100), $actor->id(), $this->clock->now());

        return new DecideEligibilityResponse($this->presenter->record($actor, $organisation));
    }
}
