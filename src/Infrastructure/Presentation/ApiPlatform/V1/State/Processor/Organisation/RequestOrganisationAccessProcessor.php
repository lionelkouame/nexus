<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Organisation\RequestOrganisationAccess\RequestOrganisationAccessRequest;
use App\Application\UseCase\Organisation\RequestOrganisationAccess\RequestOrganisationAccessUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\OrganisationAccessOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\RequestOrganisationAccessInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<RequestOrganisationAccessInput, OrganisationAccessOutput>
 */
final readonly class RequestOrganisationAccessProcessor implements ProcessorInterface
{
    public function __construct(
        private RequestOrganisationAccessUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrganisationAccessOutput
    {
        return OrganisationAccessOutput::fromReadModel($this->useCase->execute(new RequestOrganisationAccessRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->email, $data->endsOn))->readModel);
    }
}
