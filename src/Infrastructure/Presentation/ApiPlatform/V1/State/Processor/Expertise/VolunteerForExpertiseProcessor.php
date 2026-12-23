<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Expertise;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Expertise\VolunteerForExpertise\VolunteerForExpertiseRequest;
use App\Application\UseCase\Expertise\VolunteerForExpertise\VolunteerForExpertiseUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Expertise\VolunteerForExpertiseInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Mission\ParticipationOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<VolunteerForExpertiseInput, ParticipationOutput>
 */
final readonly class VolunteerForExpertiseProcessor implements ProcessorInterface
{
    public function __construct(
        private VolunteerForExpertiseUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ParticipationOutput
    {
        return ParticipationOutput::fromReadModel($this->useCase->execute(new VolunteerForExpertiseRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->noConflict, $data->conflict))->readModel);
    }
}
