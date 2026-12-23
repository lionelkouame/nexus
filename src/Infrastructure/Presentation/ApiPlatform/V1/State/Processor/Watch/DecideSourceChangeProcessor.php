<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Watch;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeRequest;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\DecideSourceChangeInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\WatchedSourceOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<DecideSourceChangeInput, WatchedSourceOutput>
 */
final readonly class DecideSourceChangeProcessor implements ProcessorInterface
{
    public function __construct(
        private DecideSourceChangeUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WatchedSourceOutput
    {
        return WatchedSourceOutput::fromReadModel($this->useCase->execute(new DecideSourceChangeRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->decision, $data->reason))->readModel);
    }
}
