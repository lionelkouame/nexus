<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

/**
 * A demo account and what it can do, as shown on the sign-in page in development.
 */
final readonly class DemoLogin
{
    /**
     * @param string                                    $status what the account status says (AccountStatus)
     * @param list<array{place: string, label: string}> $roles  a structure or an organisation, and the translation key of the role held there
     */
    public function __construct(
        public string $email,
        public string $name,
        public string $status,
        public bool $platformAdmin,
        public bool $secondFactor,
        public array $roles,
    ) {}
}
