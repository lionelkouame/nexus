<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Membership distinct from the habilitation (issue #99, LOT 01 step 3). Taking over: every
 * person who holds a habilitation in a structure today is a member of it, so each receives an
 * active membership in the "volunteer" category, effective from their first habilitation there;
 * nothing is reset.
 */
final class Version20261211011246 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Memberships, and an active "volunteer" membership for each current member';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE memberships (account_id UUID NOT NULL, structure_id UUID NOT NULL, category VARCHAR(30) NOT NULL, status VARCHAR(20) NOT NULL, effective_from TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_memberships_structure ON memberships (structure_id, status)');
        $this->addSql('CREATE UNIQUE INDEX uniq_memberships_account_structure ON memberships (account_id, structure_id)');
        $this->addSql("INSERT INTO memberships (id, account_id, structure_id, category, status, effective_from) SELECT gen_random_uuid(), account_id, structure_id, 'volunteer', 'active', MIN(granted_at) FROM habilitations GROUP BY account_id, structure_id");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE memberships');
    }
}
