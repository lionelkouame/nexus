<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Watch;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Watch\ListStructureSources\ListStructureSourcesRequest;
use App\Application\UseCase\Watch\ListStructureSources\ListStructureSourcesUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\WatchedSourceOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<WatchedSourceOutput>
 */
final readonly class ListStructureSourcesProvider implements ProviderInterface
{
    public function __construct(
        private ListStructureSourcesUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{structureId?: string} $uriVariables
     *
     * @return list<WatchedSourceOutput>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(WatchedSourceOutput::fromReadModel(...), $this->useCase->execute(new ListStructureSourcesRequest($this->currentUser->id(), $uriVariables['structureId'] ?? ''))->readModel);
    }
}
