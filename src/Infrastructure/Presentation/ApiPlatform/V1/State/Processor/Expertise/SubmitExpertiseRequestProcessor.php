<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Expertise\SubmitExpertiseRequest\SubmitExpertiseRequestRequest;
use App\Application\UseCase\Expertise\SubmitExpertiseRequest\SubmitExpertiseRequestUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\ExpertiseOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\SubmitExpertiseRequestInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<SubmitExpertiseRequestInput, ExpertiseOutput>
 */
final readonly class SubmitExpertiseRequestProcessor implements ProcessorInterface
{
    public function __construct(
        private SubmitExpertiseRequestUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ExpertiseOutput
    {
        return ExpertiseOutput::fromReadModel($this->useCase->execute(new SubmitExpertiseRequestRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->subject, $data->scope, $data->deliverable, $data->wishedOn, $data->skill, $data->referenceId, $data->reference, $data->shareName))->readModel);
    }
}
