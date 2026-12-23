<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Demonstration;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Demonstration\PlayDemoGame\PlayDemoGameRequest;
use App\Application\UseCase\Demonstration\PlayDemoGame\PlayDemoGameUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration\DemoBoardOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration\PlayDemoGameInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<PlayDemoGameInput, DemoBoardOutput>
 */
final readonly class PlayDemoGameProcessor implements ProcessorInterface
{
    public function __construct(
        private PlayDemoGameUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DemoBoardOutput
    {
        return DemoBoardOutput::fromReadModel($this->useCase->execute(new PlayDemoGameRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->move, $data->days))->readModel);
    }
}
