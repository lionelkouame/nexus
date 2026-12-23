<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionRequest;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\DecidePlanSuggestionInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\PlanSuggestionOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<DecidePlanSuggestionInput, PlanSuggestionOutput>
 */
final readonly class DecidePlanSuggestionProcessor implements ProcessorInterface
{
    public function __construct(
        private DecidePlanSuggestionUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PlanSuggestionOutput
    {
        return PlanSuggestionOutput::fromReadModel($this->useCase->execute(new DecidePlanSuggestionRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->decision, $data->reason, $data->reviewOn, $data->responsible, $data->dueOn, $data->expectedProof, $data->relatedItem))->readModel);
    }
}
