<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Report;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Report\GetInternationalReport\GetInternationalReportRequest;
use App\Application\UseCase\Report\GetInternationalReport\GetInternationalReportUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Report\InternationalReportOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\QueryParameters;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<InternationalReportOutput>
 */
final readonly class GetInternationalReportProvider implements ProviderInterface
{
    public function __construct(
        private GetInternationalReportUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): InternationalReportOutput
    {
        $query = QueryParameters::fromContext($context);

        return InternationalReportOutput::fromReadModel($this->useCase->execute(new GetInternationalReportRequest($this->currentUser->id(), $query->string('quarter')))->readModel);
    }
}
