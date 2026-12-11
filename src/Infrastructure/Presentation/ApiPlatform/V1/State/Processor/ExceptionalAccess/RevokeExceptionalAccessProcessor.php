<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\ExceptionalAccess;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\ExceptionalAccess\RevokeExceptionalAccess\RevokeExceptionalAccessRequest;
use App\Application\UseCase\ExceptionalAccess\RevokeExceptionalAccess\RevokeExceptionalAccessUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\ExceptionalAccess\ExceptionalAccessOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<null, ExceptionalAccessOutput>
 */
final readonly class RevokeExceptionalAccessProcessor implements ProcessorInterface
{
    public function __construct(
        private RevokeExceptionalAccessUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ExceptionalAccessOutput
    {
        return ExceptionalAccessOutput::fromReadModel($this->useCase->execute(new RevokeExceptionalAccessRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
