<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Organisation\AddEligibilityCriterion\AddEligibilityCriterionRequest;
use App\Application\UseCase\Organisation\AddEligibilityCriterion\AddEligibilityCriterionUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\AddEligibilityCriterionInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\EligibilityCriterionOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<AddEligibilityCriterionInput, EligibilityCriterionOutput>
 */
final readonly class AddEligibilityCriterionProcessor implements ProcessorInterface
{
    public function __construct(
        private AddEligibilityCriterionUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{structureId?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): EligibilityCriterionOutput
    {
        return EligibilityCriterionOutput::fromReadModel($this->useCase->execute(new AddEligibilityCriterionRequest($this->currentUser->id(), $uriVariables['structureId'] ?? '', $data->label))->readModel);
    }
}
