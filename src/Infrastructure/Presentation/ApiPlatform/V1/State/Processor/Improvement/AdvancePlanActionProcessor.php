<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionRequest;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\AdvancePlanActionInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\PlanActionOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<AdvancePlanActionInput, PlanActionOutput>
 */
final readonly class AdvancePlanActionProcessor implements ProcessorInterface
{
    public function __construct(
        private AdvancePlanActionUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PlanActionOutput
    {
        return PlanActionOutput::fromReadModel($this->useCase->execute(new AdvancePlanActionRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->step, $data->reason, $data->dueOn, $data->responsible))->readModel);
    }
}
