<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Organisation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Organisation\RecordEligibilityCheck\RecordEligibilityCheckRequest;
use App\Application\UseCase\Organisation\RecordEligibilityCheck\RecordEligibilityCheckUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\OrganisationOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Organisation\RecordEligibilityCheckInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<RecordEligibilityCheckInput, OrganisationOutput>
 */
final readonly class RecordEligibilityCheckProcessor implements ProcessorInterface
{
    public function __construct(
        private RecordEligibilityCheckUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OrganisationOutput
    {
        return OrganisationOutput::fromReadModel($this->useCase->execute(new RecordEligibilityCheckRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->criterionId, true === $data->met, $data->reference, $data->validUntil))->readModel);
    }
}
