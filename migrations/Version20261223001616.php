<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Official source watch (issue #131, LOT 04 § 3): the sources followed by the structures, the
 * changes seen in them with their separate dates, and their history (added to, never changed).
 */
final class Version20261223001616 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Watched sources, source changes and their history';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE source_changes (source_id UUID NOT NULL, number INT NOT NULL, nature VARCHAR(20) NOT NULL, reference VARCHAR NOT NULL, summary TEXT NOT NULL, limits TEXT DEFAULT NULL, published_on VARCHAR DEFAULT NULL, in_force_on VARCHAR DEFAULT NULL, applies_on VARCHAR DEFAULT NULL, transposed_by VARCHAR DEFAULT NULL, reported_by UUID NOT NULL, reported_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, status VARCHAR(20) NOT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_source_changes_status ON source_changes (source_id, status)');
        $this->addSql('CREATE UNIQUE INDEX uniq_source_changes_number ON source_changes (source_id, number)');
        $this->addSql('CREATE TABLE source_events (source_id UUID NOT NULL, kind VARCHAR(30) NOT NULL, change_number INT DEFAULT NULL, note TEXT DEFAULT NULL, actor_id UUID NOT NULL, occurred_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_source_events_source ON source_events (source_id, occurred_at)');
        $this->addSql('CREATE TABLE watched_sources (structure_id UUID NOT NULL, name VARCHAR NOT NULL, publisher VARCHAR NOT NULL, address VARCHAR(500) NOT NULL, territory VARCHAR(100) NOT NULL, frequency VARCHAR(20) NOT NULL, proposed_by UUID NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, status VARCHAR(20) NOT NULL, last_change_number INT NOT NULL, last_checked_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, last_check_failed BOOLEAN NOT NULL, next_check_on VARCHAR DEFAULT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_watched_sources_structure ON watched_sources (structure_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE source_changes');
        $this->addSql('DROP TABLE source_events');
        $this->addSql('DROP TABLE watched_sources');
    }
}
