<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Improvement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Improvement\SchedulePlanReview\SchedulePlanReviewRequest;
use App\Application\UseCase\Improvement\SchedulePlanReview\SchedulePlanReviewUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\PlanReviewOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\SchedulePlanReviewInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<SchedulePlanReviewInput, PlanReviewOutput>
 */
final readonly class SchedulePlanReviewProcessor implements ProcessorInterface
{
    public function __construct(
        private SchedulePlanReviewUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PlanReviewOutput
    {
        return PlanReviewOutput::fromReadModel($this->useCase->execute(new SchedulePlanReviewRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->kind, $data->title, $data->nextReviewOn, $data->lastReviewedOn))->readModel);
    }
}
