<?php

declare(strict_types=1);

namespace App\Application\UseCase\Account\ChangePassword;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Account\AccountDetails;

final readonly class ChangePasswordResponse implements UseCaseResponseInterface
{
    public function __construct(
        public AccountDetails $readModel,
    ) {}
}
