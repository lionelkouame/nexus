<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Requests for expertise: requests, declarations of the volunteers and deliverables (issue #135,
 * LOT 04 § 5).
 */
final class Version20261223021619 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Expertise: requests, declarations of interests and deliverables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE expert_commitments (request_id UUID NOT NULL, account_id UUID NOT NULL, conflict TEXT DEFAULT NULL, declared_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_expert_commitments_account ON expert_commitments (request_id, account_id)');
        $this->addSql('CREATE TABLE expertise_deliverables (request_id UUID NOT NULL, number INT NOT NULL, content TEXT NOT NULL, sources TEXT NOT NULL, limits TEXT NOT NULL, author_id UUID NOT NULL, submitted_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, status VARCHAR(20) NOT NULL, review_note TEXT DEFAULT NULL, reviewed_by UUID DEFAULT NULL, reviewed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_expertise_deliverables_number ON expertise_deliverables (request_id, number)');
        $this->addSql('CREATE TABLE expertise_requests (organisation_id UUID NOT NULL, structure_id UUID NOT NULL, name_shared BOOLEAN NOT NULL, subject VARCHAR NOT NULL, scope TEXT NOT NULL, deliverable VARCHAR(20) NOT NULL, skill VARCHAR(60) DEFAULT NULL, reference VARCHAR DEFAULT NULL, source_change_id UUID DEFAULT NULL, wished_on VARCHAR NOT NULL, submitted_by UUID NOT NULL, submitted_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, status VARCHAR(20) NOT NULL, mission_id UUID DEFAULT NULL, answer TEXT DEFAULT NULL, existing_work TEXT DEFAULT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_expertise_requests_organisation ON expertise_requests (organisation_id)');
        $this->addSql('CREATE INDEX idx_expertise_requests_structure ON expertise_requests (structure_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_expertise_requests_mission ON expertise_requests (mission_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE expert_commitments');
        $this->addSql('DROP TABLE expertise_deliverables');
        $this->addSql('DROP TABLE expertise_requests');
    }
}
