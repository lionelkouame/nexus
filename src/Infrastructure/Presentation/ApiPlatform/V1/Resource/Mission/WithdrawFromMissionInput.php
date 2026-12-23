<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Mission;

use Symfony\Component\Validator\Constraints as Assert;

final class WithdrawFromMissionInput
{
    /** The member a coordinator releases; nothing to withdraw oneself. */
    #[Assert\Length(max: 50)]
    public ?string $accountId = null;
}
