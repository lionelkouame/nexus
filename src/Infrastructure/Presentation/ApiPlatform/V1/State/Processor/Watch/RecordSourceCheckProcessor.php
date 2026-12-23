<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Watch;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Watch\RecordSourceCheck\RecordSourceCheckRequest;
use App\Application\UseCase\Watch\RecordSourceCheck\RecordSourceCheckUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\RecordSourceCheckInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\WatchedSourceOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<RecordSourceCheckInput, WatchedSourceOutput>
 */
final readonly class RecordSourceCheckProcessor implements ProcessorInterface
{
    public function __construct(
        private RecordSourceCheckUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WatchedSourceOutput
    {
        return WatchedSourceOutput::fromReadModel($this->useCase->execute(new RecordSourceCheckRequest($this->currentUser->id(), $uriVariables['id'] ?? '', true === $data->reachable, $data->note))->readModel);
    }
}
