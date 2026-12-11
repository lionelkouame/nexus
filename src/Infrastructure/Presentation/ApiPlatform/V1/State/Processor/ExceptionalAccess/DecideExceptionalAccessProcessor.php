<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\ExceptionalAccess;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\ExceptionalAccess\DecideExceptionalAccess\DecideExceptionalAccessRequest;
use App\Application\UseCase\ExceptionalAccess\DecideExceptionalAccess\DecideExceptionalAccessUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\ExceptionalAccess\DecideExceptionalAccessInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\ExceptionalAccess\ExceptionalAccessOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<DecideExceptionalAccessInput, ExceptionalAccessOutput>
 */
final readonly class DecideExceptionalAccessProcessor implements ProcessorInterface
{
    public function __construct(
        private DecideExceptionalAccessUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ExceptionalAccessOutput
    {
        return ExceptionalAccessOutput::fromReadModel($this->useCase->execute(new DecideExceptionalAccessRequest($this->currentUser->id(), $uriVariables['id'] ?? '', true === $data->approve))->readModel);
    }
}
