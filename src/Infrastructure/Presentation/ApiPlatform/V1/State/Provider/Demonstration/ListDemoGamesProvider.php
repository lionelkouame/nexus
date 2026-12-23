<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Demonstration;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Demonstration\ListDemoGames\ListDemoGamesRequest;
use App\Application\UseCase\Demonstration\ListDemoGames\ListDemoGamesUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration\DemoGameSummaryOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<DemoGameSummaryOutput>
 */
final readonly class ListDemoGamesProvider implements ProviderInterface
{
    public function __construct(
        private ListDemoGamesUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @return list<DemoGameSummaryOutput>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(DemoGameSummaryOutput::fromReadModel(...), $this->useCase->execute(new ListDemoGamesRequest($this->currentUser->id()))->readModel);
    }
}
