<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Expertise;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Expertise\GetExpertiseRequest\GetExpertiseRequestRequest;
use App\Application\UseCase\Expertise\GetExpertiseRequest\GetExpertiseRequestUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\ExpertiseOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<ExpertiseOutput>
 */
final readonly class GetExpertiseRequestProvider implements ProviderInterface
{
    public function __construct(
        private GetExpertiseRequestUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ExpertiseOutput
    {
        return ExpertiseOutput::fromReadModel($this->useCase->execute(new GetExpertiseRequestRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
