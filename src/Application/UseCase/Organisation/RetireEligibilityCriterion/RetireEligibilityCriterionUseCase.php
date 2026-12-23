<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\RetireEligibilityCriterion;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\EligibilityCriterionNotFoundException;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ReadModel\Organisation\EligibilityCriterionDetails;
use App\Domain\ValueObject\Mandate\Power;
use App\Domain\ValueObject\Organisation\EligibilityCriterionId;

/**
 * The competent authority stops using a criterion. The verifications already made are kept.
 *
 * @implements UseCaseInterface<RetireEligibilityCriterionRequest, RetireEligibilityCriterionResponse>
 */
final readonly class RetireEligibilityCriterionUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private OrganisationAccessControl $access,
        private CompetentAuthority $authority,
        private OrganisationRepositoryInterface $organisations,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RetireEligibilityCriterionRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws EligibilityCriterionNotFoundException
     * @throws InvalidOrganisationException
     */
    public function execute(UseCaseRequestInterface $request): RetireEligibilityCriterionResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $criterion = $this->organisations->getCriterion(EligibilityCriterionId::make($request->criterionId, $this->idValidator));
        } catch (InvalidValueException) {
            throw EligibilityCriterionNotFoundException::withId($request->criterionId);
        }
        if (!$this->access->readsRecords($actor, $criterion->structureId())) {
            throw EligibilityCriterionNotFoundException::withId($request->criterionId);
        }
        $this->authority->require($actor, $criterion->structureId(), Power::DecideEligibility);
        $criterion->retire();
        $this->organisations->saveCriterion($criterion);

        return new RetireEligibilityCriterionResponse(EligibilityCriterionDetails::of($criterion, null, $this->clock->now()));
    }
}
