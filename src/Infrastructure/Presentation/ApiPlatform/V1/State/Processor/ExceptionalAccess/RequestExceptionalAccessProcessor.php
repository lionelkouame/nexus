<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\ExceptionalAccess;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\ExceptionalAccess\RequestExceptionalAccess\RequestExceptionalAccessRequest;
use App\Application\UseCase\ExceptionalAccess\RequestExceptionalAccess\RequestExceptionalAccessUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\ExceptionalAccess\RequestExceptionalAccessInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\ExceptionalAccess\ExceptionalAccessOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<RequestExceptionalAccessInput, ExceptionalAccessOutput>
 */
final readonly class RequestExceptionalAccessProcessor implements ProcessorInterface
{
    public function __construct(
        private RequestExceptionalAccessUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ExceptionalAccessOutput
    {
        return ExceptionalAccessOutput::fromReadModel($this->useCase->execute(new RequestExceptionalAccessRequest($this->currentUser->id(), $data->structureId, $data->role, $data->justification, $data->hours))->readModel);
    }
}
