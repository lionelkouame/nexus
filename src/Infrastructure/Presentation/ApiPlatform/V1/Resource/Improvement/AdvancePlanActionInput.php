<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Improvement;

use Symfony\Component\Validator\Constraints as Assert;

final class AdvancePlanActionInput
{
    #[Assert\Choice(choices: ['start', 'declare', 'verify', 'close', 'reopen', 'reschedule', 'reassign'])]
    public string $step = '';

    #[Assert\Length(max: 2000)]
    public ?string $reason = null;

    #[Assert\Date]
    public ?string $dueOn = null;

    #[Assert\Length(max: 50)]
    public ?string $responsible = null;
}
