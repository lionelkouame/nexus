<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Membership;

use Symfony\Component\Validator\Constraints as Assert;

final class ChangeMembershipInput
{
    #[Assert\Choice(choices: ['volunteer', 'expert_volunteer', 'benefactor_person', 'benefactor_organisation', 'honorary'])]
    public ?string $category = null;

    #[Assert\Choice(choices: ['active', 'suspended', 'ended'])]
    public ?string $status = null;
}
