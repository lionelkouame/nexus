<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Organisation\RegisterOrganisation\RegisterOrganisationRequest;
use App\Application\UseCase\Organisation\RegisterOrganisation\RegisterOrganisationUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\OrganisationOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\RegisterOrganisationInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<RegisterOrganisationInput, OrganisationOutput>
 */
final readonly class RegisterOrganisationProcessor implements ProcessorInterface
{
    public function __construct(
        private RegisterOrganisationUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{structureId?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrganisationOutput
    {
        return OrganisationOutput::fromReadModel($this->useCase->execute(new RegisterOrganisationRequest($this->currentUser->id(), $uriVariables['structureId'] ?? '', $data->name, $data->legalIdentifier, $data->fictitious))->readModel);
    }
}
