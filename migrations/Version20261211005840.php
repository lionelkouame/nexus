<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Exceptional accesses (issue #100): a justified request, approved by another platform
 * administrator, limited to one structure, one role and at most 24 hours, and the trace of its uses.
 */
final class Version20261211005840 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Exceptional accesses and the trace of their uses';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE exceptional_access_uses (access_id UUID NOT NULL, used_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_exceptional_access_uses_access ON exceptional_access_uses (access_id, used_at)');
        $this->addSql('CREATE TABLE exceptional_accesses (beneficiary_id UUID NOT NULL, structure_id UUID NOT NULL, role VARCHAR(20) NOT NULL, justification TEXT NOT NULL, hours SMALLINT NOT NULL, requested_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, status VARCHAR(20) NOT NULL, decided_by UUID DEFAULT NULL, decided_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, ends_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, revoked_by UUID DEFAULT NULL, revoked_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, last_used_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_exceptional_accesses_beneficiary ON exceptional_accesses (beneficiary_id, structure_id, status)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE exceptional_access_uses');
        $this->addSql('DROP TABLE exceptional_accesses');
    }
}
