<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Organisation\DesignateRepresentative\DesignateRepresentativeRequest;
use App\Application\UseCase\Organisation\DesignateRepresentative\DesignateRepresentativeUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\DesignateRepresentativeInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\OrganisationAccessOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<DesignateRepresentativeInput, OrganisationAccessOutput>
 */
final readonly class DesignateRepresentativeProcessor implements ProcessorInterface
{
    public function __construct(
        private DesignateRepresentativeUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrganisationAccessOutput
    {
        return OrganisationAccessOutput::fromReadModel($this->useCase->execute(new DesignateRepresentativeRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->email, $data->reference, $data->endsOn))->readModel);
    }
}
