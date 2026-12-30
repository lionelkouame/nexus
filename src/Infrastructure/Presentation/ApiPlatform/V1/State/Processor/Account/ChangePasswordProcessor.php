<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Account;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Account\ChangePassword\ChangePasswordRequest;
use App\Application\UseCase\Account\ChangePassword\ChangePasswordUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Account\AccountOutput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Account\ChangePasswordInput;
use App\Infrastructure\Security\Symfony\CurrentSession;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<ChangePasswordInput, AccountOutput>
 */
final readonly class ChangePasswordProcessor implements ProcessorInterface
{
    public function __construct(
        private ChangePasswordUseCase $useCase,
        private CurrentUser $currentUser,
        private CurrentSession $currentSession,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AccountOutput
    {
        $account = $this->useCase->execute(new ChangePasswordRequest($this->currentUser->id(), $data->currentPassword, $data->newPassword))->readModel;
        $this->currentSession->goOn();

        return AccountOutput::fromReadModel($account);
    }
}
