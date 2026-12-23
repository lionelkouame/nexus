<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Demonstration;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Demonstration\GetDemoGame\GetDemoGameRequest;
use App\Application\UseCase\Demonstration\GetDemoGame\GetDemoGameUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration\DemoBoardOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<DemoBoardOutput>
 */
final readonly class GetDemoGameProvider implements ProviderInterface
{
    public function __construct(
        private GetDemoGameUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): DemoBoardOutput
    {
        return DemoBoardOutput::fromReadModel($this->useCase->execute(new GetDemoGameRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
