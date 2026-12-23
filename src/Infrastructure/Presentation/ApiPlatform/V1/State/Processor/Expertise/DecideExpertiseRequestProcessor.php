<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Expertise\DecideExpertiseRequest\DecideExpertiseRequestRequest;
use App\Application\UseCase\Expertise\DecideExpertiseRequest\DecideExpertiseRequestUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\DecideExpertiseRequestInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\ExpertiseOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<DecideExpertiseRequestInput, ExpertiseOutput>
 */
final readonly class DecideExpertiseRequestProcessor implements ProcessorInterface
{
    public function __construct(
        private DecideExpertiseRequestUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ExpertiseOutput
    {
        return ExpertiseOutput::fromReadModel($this->useCase->execute(new DecideExpertiseRequestRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->decision, $data->answer, $data->projectId, $data->dueOn, $data->existingWork))->readModel);
    }
}
