<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The history of a plan keeps the new due date of a postponement, for the reports about a past day
 * (issue #136, LOT 04 § 6).
 */
final class Version20261223015435 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Improvement plans: due date kept in the history of a postponement';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE plan_events ADD due_on VARCHAR DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE plan_events DROP due_on');
    }
}
