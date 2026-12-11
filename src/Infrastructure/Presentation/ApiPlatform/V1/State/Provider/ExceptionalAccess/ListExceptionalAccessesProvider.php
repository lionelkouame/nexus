<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\ExceptionalAccess;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\ExceptionalAccess\ListExceptionalAccesses\ListExceptionalAccessesRequest;
use App\Application\UseCase\ExceptionalAccess\ListExceptionalAccesses\ListExceptionalAccessesUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\ExceptionalAccess\ExceptionalAccessOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<ExceptionalAccessOutput>
 */
final readonly class ListExceptionalAccessesProvider implements ProviderInterface
{
    public function __construct(
        private ListExceptionalAccessesUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @return list<ExceptionalAccessOutput>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(ExceptionalAccessOutput::fromReadModel(...), $this->useCase->execute(new ListExceptionalAccessesRequest($this->currentUser->id()))->readModel->items);
    }
}
