<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Collective reports: what each organisation shares, and which organisations are fictitious (issue
 * #137, LOT 04 § 7). Those recorded before this date are all fictitious: the project held no other.
 */
final class Version20261223024304 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Collective reports: shared indicators and fictitious organisations';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE indicator_decisions (organisation_id UUID NOT NULL, indicator VARCHAR(30) NOT NULL, level VARCHAR(20) NOT NULL, decided_by UUID NOT NULL, decided_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_indicator_decisions_organisation ON indicator_decisions (organisation_id)');
        $this->addSql('ALTER TABLE organisations ADD fictitious BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE organisations ALTER fictitious DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE indicator_decisions');
        $this->addSql('ALTER TABLE organisations DROP fictitious');
    }
}
