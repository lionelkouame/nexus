<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Account;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Account\DeactivateSecondFactor\DeactivateSecondFactorRequest;
use App\Application\UseCase\Account\DeactivateSecondFactor\DeactivateSecondFactorUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Account\AccountOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Account\SecondFactorCodeInput;
use App\Infrastructure\Security\Symfony\CurrentSession;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<SecondFactorCodeInput, AccountOutput>
 */
final readonly class DeactivateSecondFactorProcessor implements ProcessorInterface
{
    public function __construct(
        private DeactivateSecondFactorUseCase $useCase,
        private CurrentUser $currentUser,
        private CurrentSession $currentSession,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AccountOutput
    {
        $account = $this->useCase->execute(new DeactivateSecondFactorRequest($this->currentUser->id(), $data->code))->readModel;
        $this->currentSession->goOn();

        return AccountOutput::fromReadModel($account);
    }
}
