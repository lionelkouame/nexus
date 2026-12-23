<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Organisation\DecideOrganisationAccess\DecideOrganisationAccessRequest;
use App\Application\UseCase\Organisation\DecideOrganisationAccess\DecideOrganisationAccessUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\DecideOrganisationAccessInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\OrganisationAccessOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<DecideOrganisationAccessInput, OrganisationAccessOutput>
 */
final readonly class DecideOrganisationAccessProcessor implements ProcessorInterface
{
    public function __construct(
        private DecideOrganisationAccessUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrganisationAccessOutput
    {
        return OrganisationAccessOutput::fromReadModel($this->useCase->execute(new DecideOrganisationAccessRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->decision, $data->reason))->readModel);
    }
}
