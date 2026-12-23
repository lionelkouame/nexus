<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RecordEligibilityCheck;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Organisation\OrganisationJournal;
use App\Application\Service\Organisation\OrganisationPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\OrganisationCheck;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\EligibilityCriterionNotFoundException;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Organisation\OrganisationAlreadyExistsException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Organisation\EligibilityCriterionId;
use App\Domain\ValueObject\Organisation\OrganisationCheckId;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;

/**
 * An administrator of the structure verifies one criterion for an organisation, from a proof whose
 * reference is kept. It prepares the decision and does not take it.
 *
 * @implements UseCaseInterface<RecordEligibilityCheckRequest, RecordEligibilityCheckResponse>
 */
final readonly class RecordEligibilityCheckUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private OrganisationRepositoryInterface $organisations,
        private OrganisationJournal $journal,
        private OrganisationPresenter $presenter,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RecordEligibilityCheckRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws OrganisationNotFoundException
     * @throws EligibilityCriterionNotFoundException
     * @throws InvalidOrganisationException
     * @throws OrganisationAlreadyExistsException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): RecordEligibilityCheckResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $organisation = $this->access->administered($actor, $request->organisationId);
        try {
            $criterion = $this->organisations->getCriterion(EligibilityCriterionId::make($request->criterionId, $this->idValidator));
        } catch (InvalidValueException) {
            throw EligibilityCriterionNotFoundException::withId($request->criterionId);
        }
        if (!$criterion->structureId()->equals($organisation->structureId())) {
            throw EligibilityCriterionNotFoundException::withId($request->criterionId);
        }
        if (!$criterion->isActive()) {
            throw InvalidOrganisationException::criterionRetired();
        }
        $now = $this->clock->now();
        $reference = new Label($request->reference, 190);
        $check = new OrganisationCheck(OrganisationCheckId::make($this->idGenerator->generate()), $organisation->id(), $criterion->id(), $request->met, $reference, null === $request->validUntil || '' === $request->validUntil ? null : new Day($request->validUntil), $actor->id(), $now);
        $this->journal->organisation($organisation, $request->met ? OrganisationEventKind::CriterionMet : OrganisationEventKind::CriterionNotMet, new Text($criterion->label()->value().' ('.$reference->value().')'), $actor->id(), $now, $check);

        return new RecordEligibilityCheckResponse($this->presenter->record($actor, $organisation));
    }
}
