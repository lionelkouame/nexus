<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Mission;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Mission\WithdrawFromMission\WithdrawFromMissionRequest;
use App\Application\UseCase\Mission\WithdrawFromMission\WithdrawFromMissionUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Mission\ParticipationOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Mission\WithdrawFromMissionInput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<WithdrawFromMissionInput, ParticipationOutput>
 */
final readonly class WithdrawFromMissionProcessor implements ProcessorInterface
{
    public function __construct(
        private WithdrawFromMissionUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ParticipationOutput
    {
        return ParticipationOutput::fromReadModel($this->useCase->execute(new WithdrawFromMissionRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->accountId))->readModel);
    }
}
