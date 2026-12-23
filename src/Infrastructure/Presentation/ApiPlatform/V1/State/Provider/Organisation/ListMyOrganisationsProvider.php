<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Provider\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Application\UseCase\Organisation\ListMyOrganisations\ListMyOrganisationsRequest;
use App\Application\UseCase\Organisation\ListMyOrganisations\ListMyOrganisationsUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\MyOrganisationOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProviderInterface<MyOrganisationOutput>
 */
final readonly class ListMyOrganisationsProvider implements ProviderInterface
{
    public function __construct(
        private ListMyOrganisationsUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @return list<MyOrganisationOutput>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(MyOrganisationOutput::fromReadModel(...), $this->useCase->execute(new ListMyOrganisationsRequest($this->currentUser->id()))->readModel);
    }
}
