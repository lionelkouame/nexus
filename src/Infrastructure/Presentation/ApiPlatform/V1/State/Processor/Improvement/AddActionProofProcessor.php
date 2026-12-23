<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Improvement\AddActionProof\AddActionProofRequest;
use App\Application\UseCase\Improvement\AddActionProof\AddActionProofUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\AddActionProofInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\PlanActionOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<AddActionProofInput, PlanActionOutput>
 */
final readonly class AddActionProofProcessor implements ProcessorInterface
{
    public function __construct(
        private AddActionProofUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PlanActionOutput
    {
        return PlanActionOutput::fromReadModel($this->useCase->execute(new AddActionProofRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->reference))->readModel);
    }
}
