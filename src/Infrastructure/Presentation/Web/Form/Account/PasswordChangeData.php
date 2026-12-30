<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Form\Account;

use Symfony\Component\Validator\Constraints as Assert;

final class PasswordChangeData
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 4096)]
    public string $currentPassword = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 12, max: 4096)]
    public string $newPassword = '';
}
