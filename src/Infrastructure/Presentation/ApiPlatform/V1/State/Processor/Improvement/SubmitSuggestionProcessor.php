<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionRequest;
use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\PlanSuggestionOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\SubmitSuggestionInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<SubmitSuggestionInput, PlanSuggestionOutput>
 */
final readonly class SubmitSuggestionProcessor implements ProcessorInterface
{
    public function __construct(
        private SubmitSuggestionUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PlanSuggestionOutput
    {
        return PlanSuggestionOutput::fromReadModel($this->useCase->execute(new SubmitSuggestionRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->title, $data->content, $data->nature, $data->finding, $data->referenceId, $data->reference, $data->lessonId, $data->applicability, $data->limits, $data->justification))->readModel);
    }
}
