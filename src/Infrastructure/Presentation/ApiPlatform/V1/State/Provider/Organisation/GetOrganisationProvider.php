<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Organisation\GetOrganisation\GetOrganisationRequest;
use App\Application\UseCase\Organisation\GetOrganisation\GetOrganisationUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\OrganisationOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<OrganisationOutput>
 */
final readonly class GetOrganisationProvider implements ProviderInterface
{
    public function __construct(
        private GetOrganisationUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): OrganisationOutput
    {
        return OrganisationOutput::fromReadModel($this->useCase->execute(new GetOrganisationRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
