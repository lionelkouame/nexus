<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Report;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Report\DecideIndicatorSharing\DecideIndicatorSharingRequest;
use App\Application\UseCase\Report\DecideIndicatorSharing\DecideIndicatorSharingUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report\DecideIndicatorSharingInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report\IndicatorSharingOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<DecideIndicatorSharingInput, IndicatorSharingOutput>
 */
final readonly class DecideIndicatorSharingProcessor implements ProcessorInterface
{
    public function __construct(
        private DecideIndicatorSharingUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): IndicatorSharingOutput
    {
        return IndicatorSharingOutput::fromReadModel($this->useCase->execute(new DecideIndicatorSharingRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->indicator, $data->level))->readModel);
    }
}
