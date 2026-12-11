<?php

declare(strict_types=1);

namespace App\Tests\Behat\Context;

use App\Tests\Support\AccountFactory;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;

/**
 * Accounts and sessions. Every account uses the password "mot-de-passe-solide";
 * its id is remembered as {compte_<part before @>}, e.g. {compte_lea}.
 */
final readonly class AuthContext implements Context
{
    public function __construct(
        private Browser $browser,
        private AccountFactory $accounts,
        private SharedStorage $storage,
    ) {}

    #[Given('les comptes suivants existent :')]
    public function accountsExist(TableNode $table): void
    {
        $statuses = ['actif' => 'active', 'en attente' => 'pending', 'refusé' => 'rejected', 'suspendu' => 'suspended'];
        foreach ($table->getColumnsHash() as $row) {
            $id = $this->accounts->create(
                $row['email'],
                $row['nom'],
                $statuses[$row['statut'] ?? 'actif'] ?? 'active',
                'oui' === ($row['administrateur'] ?? 'non'),
            );
            $this->storage->set(self::key($row['email']), $id);
            if ('oui' === ($row['double authentification'] ?? 'non')) {
                $this->accounts->withSecondFactor($row['email']);
            }
        }
    }

    #[Given('je suis connecté en tant que :email')]
    public function signedInAs(string $email): void
    {
        $this->browser->client()->loginUser($this->accounts->securityUser($email), 'main');
    }

    #[Given('je ne suis pas connecté')]
    public function signedOut(): void
    {
        $this->browser->client()->getCookieJar()->clear();
    }

    public static function key(string $email): string
    {
        return 'compte_'.preg_replace('/[^a-z0-9_]/', '_', strtolower(strstr($email, '@', true) ?: $email));
    }
}
