<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Member organisations (issue #128, LOT 01 step 4): their administrative record, the personal
 * accesses to their private space, the eligibility criteria with their verifications, and the history.
 */
final class Version20261223003723 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Member organisations, accesses to their spaces, eligibility criteria and history';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE eligibility_criteria (structure_id UUID NOT NULL, label VARCHAR NOT NULL, active BOOLEAN NOT NULL, set_by UUID NOT NULL, set_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_eligibility_criteria_structure ON eligibility_criteria (structure_id)');
        $this->addSql('CREATE TABLE organisation_accesses (organisation_id UUID NOT NULL, number INT NOT NULL, account_id UUID NOT NULL, role VARCHAR(20) NOT NULL, designation_reference VARCHAR DEFAULT NULL, ends_on VARCHAR NOT NULL, status VARCHAR(20) NOT NULL, requested_by UUID NOT NULL, requested_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, accepted_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_organisation_accesses_account ON organisation_accesses (account_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_organisation_accesses_number ON organisation_accesses (organisation_id, number)');
        $this->addSql('CREATE TABLE organisation_checks (organisation_id UUID NOT NULL, criterion_id UUID NOT NULL, met BOOLEAN NOT NULL, reference VARCHAR NOT NULL, valid_until VARCHAR DEFAULT NULL, checked_by UUID NOT NULL, checked_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_organisation_checks_organisation ON organisation_checks (organisation_id, checked_at)');
        $this->addSql('CREATE TABLE organisation_events (organisation_id UUID NOT NULL, kind VARCHAR(40) NOT NULL, subject_id UUID DEFAULT NULL, note TEXT DEFAULT NULL, actor_id UUID NOT NULL, occurred_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_organisation_events_organisation ON organisation_events (organisation_id, occurred_at)');
        $this->addSql('CREATE TABLE organisations (structure_id UUID NOT NULL, name VARCHAR NOT NULL, legal_identifier VARCHAR(50) NOT NULL, registered_by UUID NOT NULL, registered_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, status VARCHAR(20) NOT NULL, agreement_reference VARCHAR DEFAULT NULL, eligibility VARCHAR(20) NOT NULL, last_access_number INT NOT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_organisations_legal_identifier ON organisations (structure_id, legal_identifier)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE eligibility_criteria');
        $this->addSql('DROP TABLE organisation_accesses');
        $this->addSql('DROP TABLE organisation_checks');
        $this->addSql('DROP TABLE organisation_events');
        $this->addSql('DROP TABLE organisations');
    }
}
