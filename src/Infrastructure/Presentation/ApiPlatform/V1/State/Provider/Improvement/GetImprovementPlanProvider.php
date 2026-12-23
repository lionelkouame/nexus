<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Improvement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanRequest;
use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\ImprovementPlanOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<ImprovementPlanOutput>
 */
final readonly class GetImprovementPlanProvider implements ProviderInterface
{
    public function __construct(
        private GetImprovementPlanUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ImprovementPlanOutput
    {
        return ImprovementPlanOutput::fromReadModel($this->useCase->execute(new GetImprovementPlanRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
