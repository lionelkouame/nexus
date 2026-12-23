<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Improvement\ReexamineSuggestion\ReexamineSuggestionRequest;
use App\Application\UseCase\Improvement\ReexamineSuggestion\ReexamineSuggestionUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\PlanSuggestionOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\ReexamineSuggestionInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<ReexamineSuggestionInput, PlanSuggestionOutput>
 */
final readonly class ReexamineSuggestionProcessor implements ProcessorInterface
{
    public function __construct(
        private ReexamineSuggestionUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PlanSuggestionOutput
    {
        return PlanSuggestionOutput::fromReadModel($this->useCase->execute(new ReexamineSuggestionRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->changeId, $data->evolution, $data->outcome, $data->reason, $data->reviewOn))->readModel);
    }
}
