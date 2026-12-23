<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Improvement;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Improvement\GetPlanReport\GetPlanReportRequest;
use App\Application\UseCase\Improvement\GetPlanReport\GetPlanReportUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement\PlanReportOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\QueryParameters;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<PlanReportOutput>
 */
final readonly class GetPlanReportProvider implements ProviderInterface
{
    public function __construct(
        private GetPlanReportUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): PlanReportOutput
    {
        $query = QueryParameters::fromContext($context);

        return PlanReportOutput::fromReadModel($this->useCase->execute(new GetPlanReportRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $query->string('from'), $query->string('to')))->readModel);
    }
}
