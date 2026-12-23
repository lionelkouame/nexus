<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Demonstration;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Demonstration\ResetDemoGame\ResetDemoGameRequest;
use App\Application\UseCase\Demonstration\ResetDemoGame\ResetDemoGameUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration\DemoBoardOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<mixed, DemoBoardOutput>
 */
final readonly class ResetDemoGameProcessor implements ProcessorInterface
{
    public function __construct(
        private ResetDemoGameUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DemoBoardOutput
    {
        return DemoBoardOutput::fromReadModel($this->useCase->execute(new ResetDemoGameRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
