<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Decisions made after the reference behind a suggestion evolved (issue #134, LOT 04 § 4).
 */
final class Version20261223013159 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Improvement plans: decisions after a reference evolved';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE plan_reexaminations (organisation_id UUID NOT NULL, suggestion_id UUID NOT NULL, change_id UUID NOT NULL, evolution VARCHAR(20) NOT NULL, outcome VARCHAR(20) NOT NULL, reason TEXT NOT NULL, review_on VARCHAR DEFAULT NULL, decided_by UUID NOT NULL, decided_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_plan_reexaminations_suggestion ON plan_reexaminations (suggestion_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE plan_reexaminations');
    }
}
