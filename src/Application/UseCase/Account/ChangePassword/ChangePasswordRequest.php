<?php

declare(strict_types=1);

namespace App\Application\UseCase\Account\ChangePassword;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class ChangePasswordRequest implements UseCaseRequestInterface
{
    public function __construct(
        public string $actorId,
        #[\SensitiveParameter]
        public string $currentPassword,
        #[\SensitiveParameter]
        public string $newPassword,
    ) {}
}
