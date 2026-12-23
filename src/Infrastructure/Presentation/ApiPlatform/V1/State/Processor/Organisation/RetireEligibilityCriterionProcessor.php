<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Organisation\RetireEligibilityCriterion\RetireEligibilityCriterionRequest;
use App\Application\UseCase\Organisation\RetireEligibilityCriterion\RetireEligibilityCriterionUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\EligibilityCriterionOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<mixed, EligibilityCriterionOutput>
 */
final readonly class RetireEligibilityCriterionProcessor implements ProcessorInterface
{
    public function __construct(
        private RetireEligibilityCriterionUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): EligibilityCriterionOutput
    {
        return EligibilityCriterionOutput::fromReadModel($this->useCase->execute(new RetireEligibilityCriterionRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
