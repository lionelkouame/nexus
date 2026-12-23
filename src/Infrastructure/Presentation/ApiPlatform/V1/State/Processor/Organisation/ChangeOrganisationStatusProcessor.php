<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Organisation\ChangeOrganisationStatus\ChangeOrganisationStatusRequest;
use App\Application\UseCase\Organisation\ChangeOrganisationStatus\ChangeOrganisationStatusUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\ChangeOrganisationStatusInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\OrganisationOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<ChangeOrganisationStatusInput, OrganisationOutput>
 */
final readonly class ChangeOrganisationStatusProcessor implements ProcessorInterface
{
    public function __construct(
        private ChangeOrganisationStatusUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrganisationOutput
    {
        return OrganisationOutput::fromReadModel($this->useCase->execute(new ChangeOrganisationStatusRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->decision, $data->reference, $data->reason))->readModel);
    }
}
