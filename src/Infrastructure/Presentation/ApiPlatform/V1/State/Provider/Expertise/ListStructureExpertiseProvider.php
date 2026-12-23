<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Expertise;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Expertise\ListStructureExpertise\ListStructureExpertiseRequest;
use App\Application\UseCase\Expertise\ListStructureExpertise\ListStructureExpertiseUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\ExpertiseSummaryOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<ExpertiseSummaryOutput>
 */
final readonly class ListStructureExpertiseProvider implements ProviderInterface
{
    public function __construct(
        private ListStructureExpertiseUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     *
     * @return list<ExpertiseSummaryOutput>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(ExpertiseSummaryOutput::fromReadModel(...), $this->useCase->execute(new ListStructureExpertiseRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
