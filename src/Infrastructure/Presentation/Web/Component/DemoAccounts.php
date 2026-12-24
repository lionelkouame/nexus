<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Component;

use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoLogin;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoLogins;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoSecondFactor;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * The accounts of the demo data on the sign-in page, folded, each with a button to sign in.
 *
 * Development only, on the server: the component is not registered in production, and the page asks
 * for it in the "dev" environment alone ("test" is there to test it).
 */
#[When('dev')]
#[When('test')]
#[AsTwigComponent]
final readonly class DemoAccounts
{
    public function __construct(
        private DemoLogins $logins,
    ) {}

    /**
     * @return array<string, non-empty-list<DemoLogin>>
     */
    public function groups(): array
    {
        return $this->logins->groups();
    }

    /**
     * Whether the name of a group is a translation key, and not the name of a structure.
     */
    public function isTranslated(string $group): bool
    {
        return \in_array($group, [DemoLogins::GUIDED, DemoLogins::PLATFORM, DemoLogins::ORGANISATIONS, DemoLogins::WITHOUT_ROLE, DemoLogins::REFUSED], true);
    }

    public function password(): string
    {
        return DemoDirectory::PASSWORD;
    }

    public function secondFactorKey(): string
    {
        return DemoSecondFactor::SECRET;
    }

    /**
     * @return list<string>
     */
    public function recoveryCodes(): array
    {
        return DemoSecondFactor::RECOVERY_CODES;
    }
}
