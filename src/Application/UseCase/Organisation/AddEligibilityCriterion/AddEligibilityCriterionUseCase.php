<?php

declare(strict_types=1);

namespace App\Application\UseCase\Organisation\AddEligibilityCriterion;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\EligibilityCriterion;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ReadModel\Organisation\EligibilityCriterionDetails;
use App\Domain\ValueObject\Mandate\Power;
use App\Domain\ValueObject\Organisation\EligibilityCriterionId;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * The competent authority of a structure sets a criterion of eligibility to ADESS Global Crisis.
 * An organisation already declared eligible stops being so until the criterion is verified.
 *
 * @implements UseCaseInterface<AddEligibilityCriterionRequest, AddEligibilityCriterionResponse>
 */
final readonly class AddEligibilityCriterionUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private CompetentAuthority $authority,
        private StructureRepositoryInterface $structures,
        private OrganisationRepositoryInterface $organisations,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param AddEligibilityCriterionRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): AddEligibilityCriterionResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $this->authority->require($actor, $structure->id(), Power::DecideEligibility);
        $now = $this->clock->now();
        $criterion = new EligibilityCriterion(EligibilityCriterionId::make($this->idGenerator->generate()), $structure->id(), new Label($request->label), $actor->id(), $now);
        $this->organisations->saveCriterion($criterion);

        return new AddEligibilityCriterionResponse(EligibilityCriterionDetails::of($criterion, null, $now));
    }
}
