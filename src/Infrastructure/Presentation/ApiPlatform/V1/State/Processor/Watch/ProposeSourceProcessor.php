<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Watch;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Watch\ProposeSource\ProposeSourceRequest;
use App\Application\UseCase\Watch\ProposeSource\ProposeSourceUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\ProposeSourceInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\WatchedSourceOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<ProposeSourceInput, WatchedSourceOutput>
 */
final readonly class ProposeSourceProcessor implements ProcessorInterface
{
    public function __construct(
        private ProposeSourceUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{structureId?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WatchedSourceOutput
    {
        return WatchedSourceOutput::fromReadModel($this->useCase->execute(new ProposeSourceRequest($this->currentUser->id(), $uriVariables['structureId'] ?? '', $data->name, $data->publisher, $data->address, $data->territory, $data->frequency))->readModel);
    }
}
