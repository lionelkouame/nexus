<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Report;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Report\GetIndicatorSharing\GetIndicatorSharingRequest;
use App\Application\UseCase\Report\GetIndicatorSharing\GetIndicatorSharingUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report\IndicatorSharingOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<IndicatorSharingOutput>
 */
final readonly class GetIndicatorSharingProvider implements ProviderInterface
{
    public function __construct(
        private GetIndicatorSharingUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): IndicatorSharingOutput
    {
        return IndicatorSharingOutput::fromReadModel($this->useCase->execute(new GetIndicatorSharingRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
