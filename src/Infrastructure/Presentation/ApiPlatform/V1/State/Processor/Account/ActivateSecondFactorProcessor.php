<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Account;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Account\ActivateSecondFactor\ActivateSecondFactorRequest;
use App\Application\UseCase\Account\ActivateSecondFactor\ActivateSecondFactorUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Account\RecoveryCodesOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Account\SecondFactorCodeInput;
use App\Infrastructure\Security\Symfony\CurrentSession;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<SecondFactorCodeInput, RecoveryCodesOutput>
 */
final readonly class ActivateSecondFactorProcessor implements ProcessorInterface
{
    public function __construct(
        private ActivateSecondFactorUseCase $useCase,
        private CurrentUser $currentUser,
        private CurrentSession $currentSession,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): RecoveryCodesOutput
    {
        $codes = $this->useCase->execute(new ActivateSecondFactorRequest($this->currentUser->id(), $data->code))->readModel->codes;
        $this->currentSession->goOn();

        return new RecoveryCodesOutput($codes);
    }
}
