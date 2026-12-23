<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Expertise\SubmitDeliverable\SubmitDeliverableRequest;
use App\Application\UseCase\Expertise\SubmitDeliverable\SubmitDeliverableUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\ExpertiseOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\SubmitDeliverableInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<SubmitDeliverableInput, ExpertiseOutput>
 */
final readonly class SubmitDeliverableProcessor implements ProcessorInterface
{
    public function __construct(
        private SubmitDeliverableUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ExpertiseOutput
    {
        return ExpertiseOutput::fromReadModel($this->useCase->execute(new SubmitDeliverableRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->content, $data->sources, $data->limits))->readModel);
    }
}
