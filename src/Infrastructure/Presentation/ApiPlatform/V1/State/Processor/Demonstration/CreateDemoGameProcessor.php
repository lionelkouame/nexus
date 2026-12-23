<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Demonstration;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Demonstration\CreateDemoGame\CreateDemoGameRequest;
use App\Application\UseCase\Demonstration\CreateDemoGame\CreateDemoGameUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration\CreateDemoGameInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration\DemoBoardOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<CreateDemoGameInput, DemoBoardOutput>
 */
final readonly class CreateDemoGameProcessor implements ProcessorInterface
{
    public function __construct(
        private CreateDemoGameUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DemoBoardOutput
    {
        return DemoBoardOutput::fromReadModel($this->useCase->execute(new CreateDemoGameRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->name, $data->referenceOn))->readModel);
    }
}
