<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Component;

use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoLogins;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * The code expected from a demo account at the second step of its sign-in. Development only, like
 * DemoAccounts.
 */
#[When('dev')]
#[When('test')]
#[AsTwigComponent]
final readonly class DemoSecondFactorCode
{
    public function __construct(
        private DemoLogins $logins,
        private CurrentUser $currentUser,
    ) {}

    public function code(): ?string
    {
        return $this->logins->secondFactorCode($this->currentUser->id());
    }
}
