<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Organisation\GetOrganisationSpace\GetOrganisationSpaceRequest;
use App\Application\UseCase\Organisation\GetOrganisationSpace\GetOrganisationSpaceUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\OrganisationSpaceOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<OrganisationSpaceOutput>
 */
final readonly class GetOrganisationSpaceProvider implements ProviderInterface
{
    public function __construct(
        private GetOrganisationSpaceUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): OrganisationSpaceOutput
    {
        return OrganisationSpaceOutput::fromReadModel($this->useCase->execute(new GetOrganisationSpaceRequest($this->currentUser->id(), $uriVariables['id'] ?? ''))->readModel);
    }
}
