<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Organisation\DecideEligibility\DecideEligibilityRequest;
use App\Application\UseCase\Organisation\DecideEligibility\DecideEligibilityUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\DecideEligibilityInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\OrganisationOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<DecideEligibilityInput, OrganisationOutput>
 */
final readonly class DecideEligibilityProcessor implements ProcessorInterface
{
    public function __construct(
        private DecideEligibilityUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrganisationOutput
    {
        return OrganisationOutput::fromReadModel($this->useCase->execute(new DecideEligibilityRequest($this->currentUser->id(), $uriVariables['id'] ?? '', true === $data->eligible, $data->reason))->readModel);
    }
}
