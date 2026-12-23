<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Demonstration;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Demonstration\InviteDemoGuest\InviteDemoGuestRequest;
use App\Application\UseCase\Demonstration\InviteDemoGuest\InviteDemoGuestUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration\DemoBoardOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Demonstration\InviteDemoGuestInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<InviteDemoGuestInput, DemoBoardOutput>
 */
final readonly class InviteDemoGuestProcessor implements ProcessorInterface
{
    public function __construct(
        private InviteDemoGuestUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): DemoBoardOutput
    {
        return DemoBoardOutput::fromReadModel($this->useCase->execute(new InviteDemoGuestRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->email, $data->startsOn, $data->endsOn))->readModel);
    }
}
