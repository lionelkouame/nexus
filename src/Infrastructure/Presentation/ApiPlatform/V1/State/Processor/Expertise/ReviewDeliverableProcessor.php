<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Expertise\ReviewDeliverable\ReviewDeliverableRequest;
use App\Application\UseCase\Expertise\ReviewDeliverable\ReviewDeliverableUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\ExpertiseOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\ReviewDeliverableInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<ReviewDeliverableInput, ExpertiseOutput>
 */
final readonly class ReviewDeliverableProcessor implements ProcessorInterface
{
    public function __construct(
        private ReviewDeliverableUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ExpertiseOutput
    {
        return ExpertiseOutput::fromReadModel($this->useCase->execute(new ReviewDeliverableRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->decision, $data->note))->readModel);
    }
}
