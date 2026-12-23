<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The fictitious demonstration: its games and the accesses of its guests, apart from every real
 * register (issue #138, LOT 04 § 8).
 */
final class Version20261223030331 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Demonstration: fictitious games and guest accesses';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE demo_games (structure_id UUID NOT NULL, name VARCHAR NOT NULL, reference_on VARCHAR NOT NULL, elapsed_days INT NOT NULL, moves JSON NOT NULL, created_by UUID NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_demo_games_structure ON demo_games (structure_id)');
        $this->addSql('CREATE TABLE demo_guests (game_id UUID NOT NULL, account_id UUID NOT NULL, starts_on VARCHAR NOT NULL, ends_on VARCHAR NOT NULL, invited_by UUID NOT NULL, invited_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, revoked_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, version INT DEFAULT 1 NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_demo_guests_game ON demo_guests (game_id)');
        $this->addSql('CREATE INDEX idx_demo_guests_account ON demo_guests (account_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE demo_games');
        $this->addSql('DROP TABLE demo_guests');
    }
}
