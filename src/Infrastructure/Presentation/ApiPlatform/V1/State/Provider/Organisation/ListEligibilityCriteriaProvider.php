<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Organisation\ListStructureOrganisations\ListStructureOrganisationsRequest;
use App\Application\UseCase\Organisation\ListStructureOrganisations\ListStructureOrganisationsUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\EligibilityCriterionOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<EligibilityCriterionOutput>
 */
final readonly class ListEligibilityCriteriaProvider implements ProviderInterface
{
    public function __construct(
        private ListStructureOrganisationsUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{structureId?: string} $uriVariables
     *
     * @return list<EligibilityCriterionOutput>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(EligibilityCriterionOutput::fromReadModel(...), $this->useCase->execute(new ListStructureOrganisationsRequest($this->currentUser->id(), $uriVariables['structureId'] ?? ''))->criteria);
    }
}
