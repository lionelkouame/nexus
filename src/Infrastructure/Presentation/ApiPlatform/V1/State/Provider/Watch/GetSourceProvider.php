<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Watch;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Watch\GetSource\GetSourceRequest;
use App\Application\UseCase\Watch\GetSource\GetSourceUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\WatchedSourceOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<WatchedSourceOutput>
 */
final readonly class GetSourceProvider implements ProviderInterface
{
    public function __construct(
        private GetSourceUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): WatchedSourceOutput
    {
        return WatchedSourceOutput::fromReadModel($this->useCase->execute(new GetSourceRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
