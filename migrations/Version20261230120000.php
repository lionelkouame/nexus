<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Failed identity checks of an account (issue #151): counted in a row, they suspend the next ones.
 */
final class Version20261230120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Failed identity checks of accounts (second factor, current password)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE accounts ADD failed_identity_checks INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE accounts ADD identity_checks_suspended_until TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE accounts DROP failed_identity_checks');
        $this->addSql('ALTER TABLE accounts DROP identity_checks_suspended_until');
    }
}
