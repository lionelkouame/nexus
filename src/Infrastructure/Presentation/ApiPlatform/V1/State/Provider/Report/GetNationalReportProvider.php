<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Report;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Report\GetNationalReport\GetNationalReportRequest;
use App\Application\UseCase\Report\GetNationalReport\GetNationalReportUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report\NationalReportOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\QueryParameters;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<NationalReportOutput>
 */
final readonly class GetNationalReportProvider implements ProviderInterface
{
    public function __construct(
        private GetNationalReportUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): NationalReportOutput
    {
        $query = QueryParameters::fromContext($context);

        return NationalReportOutput::fromReadModel($this->useCase->execute(new GetNationalReportRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $query->string('from'), $query->string('to')))->readModel);
    }
}
