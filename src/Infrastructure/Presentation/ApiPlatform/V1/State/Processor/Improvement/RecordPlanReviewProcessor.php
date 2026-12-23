<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Improvement\RecordPlanReview\RecordPlanReviewRequest;
use App\Application\UseCase\Improvement\RecordPlanReview\RecordPlanReviewUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\PlanReviewOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\RecordPlanReviewInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<RecordPlanReviewInput, PlanReviewOutput>
 */
final readonly class RecordPlanReviewProcessor implements ProcessorInterface
{
    public function __construct(
        private RecordPlanReviewUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PlanReviewOutput
    {
        return PlanReviewOutput::fromReadModel($this->useCase->execute(new RecordPlanReviewRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->outcome, $data->followUp, $data->nextReviewOn))->readModel);
    }
}
